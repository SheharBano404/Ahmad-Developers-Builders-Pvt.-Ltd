<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LeadWorkflow
{
    public function __construct(private LeadIntake $intake) {}

    public function create(User $user, array $data): Lead
    {
        Gate::forUser($user)->authorize('create', Lead::class);

        return $this->intake->transaction(function () use ($user, $data): Lead {
            $data = $this->assignedData($user, $data);
            if (blank($data['phone'] ?? null) && blank($data['email'] ?? null)) {
                throw ValidationException::withMessages(['data.phone' => 'Enter a phone number or email.']);
            }

            [$lead, $matched] = $this->intake->findOrCreate(Arr::except($data, ['note']));
            $lead->events()->create([
                'user_id' => $user->id,
                'type' => $matched ? 'repeat_manual' : 'manual_entry',
                'body' => 'Source: '.Lead::SOURCES[$data['source']].(filled($data['note'] ?? null) ? "\n".$data['note'] : ''),
            ]);

            return $lead;
        });
    }

    public function update(User $user, Lead $lead, array $data): Lead
    {
        return $this->intake->transaction(function () use ($user, $lead, $data): Lead {
            $lead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('update', $lead);
            $data = $this->assignedData($user, $data, $lead);
            if ($data['stage'] === 'lost' && blank($data['lost_reason'] ?? null)) {
                throw ValidationException::withMessages(['data.lost_reason' => 'Enter a reason for the lost lead.']);
            }
            if ($data['stage'] !== 'lost') {
                $data['lost_reason'] = null;
            }

            $lead->fill($data);
            if (blank($lead->phone) && blank($lead->email)) {
                throw ValidationException::withMessages(['data.phone' => 'Enter a phone number or email.']);
            }
            $this->saveContactKeys($lead);

            $changes = [
                'stage' => Lead::STAGES[$lead->getOriginal('stage')].' → '.Lead::STAGES[$lead->stage],
                'query_status' => Lead::QUERY_STATUSES[$lead->getOriginal('query_status')].' → '.Lead::QUERY_STATUSES[$lead->query_status],
                'assignee_id' => 'Assigned to '.($lead->assignee()->value('name') ?? 'no one').'.',
                'next_follow_up' => $lead->next_follow_up ? 'Follow up on '.$lead->next_follow_up->toDateString().'.' : 'Follow-up date cleared.',
                'lost_reason' => $lead->lost_reason ? 'Loss reason: '.$lead->lost_reason : 'Loss reason cleared.',
            ];
            foreach ($changes as $field => $body) {
                if ($lead->isDirty($field)) {
                    $lead->events()->create(['type' => $field, 'body' => $body, 'user_id' => $user->id]);
                }
            }
            $lead->save();

            return $lead;
        });
    }

    public function note(User $user, Lead $lead, array $data): void
    {
        DB::transaction(function () use ($user, $lead, $data): void {
            $lead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('update', $lead);
            $lead->events()->create([
                'type' => $data['type'],
                'body' => $data['body'],
                'user_id' => $user->id,
            ]);
        }, 3);
    }

    private function assignedData(User $user, array $data, ?Lead $lead = null): array
    {
        if (! Gate::forUser($user)->allows('manage', Lead::class)) {
            unset($data['assignee_id']);
            if (! $lead) {
                $data['assignee_id'] = $user->id;
            }
        } elseif (filled($data['assignee_id'] ?? null) && (int) $data['assignee_id'] !== $lead?->assignee_id
            && ! User::role(['sales', 'sales_manager'])->where('active', true)->whereKey($data['assignee_id'])->exists()) {
            throw ValidationException::withMessages(['data.assignee_id' => 'Choose an active sales team member.']);
        }

        return $data;
    }

    private function saveContactKeys(Lead $lead): void
    {
        foreach ($this->intake->contactKeys($lead->only(['phone', 'email'])) as $type => $value) {
            $key = DB::table('lead_contact_keys')->where(compact('type', 'value'));
            $existing = $key->value('lead_id');
            if ($existing !== null && (int) $existing !== $lead->id) {
                throw ValidationException::withMessages(['data.'.$type => 'That contact detail is already in use.']);
            }

            if ($existing === null) {
                $key->insert(['type' => $type, 'value' => $value, 'lead_id' => $lead->id]);
            }
        }
    }
}
