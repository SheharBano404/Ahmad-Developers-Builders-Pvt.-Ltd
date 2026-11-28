<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Property;
use Illuminate\Support\Facades\DB;

class LeadIntake
{
    public function website(array $data): Enquiry
    {
        return $this->transaction(function () use ($data): Enquiry {
            $property = Property::where('slug', $data['propertyId'] ?? '')->where('published', true)->first();
            $project = Project::where('slug', $data['projectId'] ?? '')->where('published', true)->first();
            if ($property && ! $project) {
                $project = $property->project()->where('published', true)->first();
            }

            [$lead, $matched] = $this->findOrCreate([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'source' => 'website',
                'project_id' => $project?->id,
                'property_id' => $property?->id,
            ]);

            $enquiry = new Enquiry(array_intersect_key($data, array_flip((new Enquiry)->getFillable())));
            $enquiry->lead()->associate($lead);
            $enquiry->save();
            $lead->events()->create([
                'type' => $matched ? 'repeat_enquiry' : 'website_enquiry',
                'body' => $enquiry->message,
                'enquiry_id' => $enquiry->id,
            ]);

            if ($lead->query_status === 'resolved') {
                $lead->update(['query_status' => 'open']);
                $lead->events()->create(['type' => 'query_status', 'body' => 'Reopened after a website enquiry.']);
            }

            return $enquiry;
        });
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction(function () use ($callback) {
            // An update acquires the SQLite write lock before the lookup and locks this row on MySQL.
            DB::table('lead_intake_lock')->where('id', 1)->update(['held' => true]);

            return $callback();
        }, 5);
    }

    /** @return array{Lead, bool} */
    public function findOrCreate(array $data): array
    {
        $keys = $this->contactKeys($data);
        $matches = [];
        foreach ($keys as $type => $value) {
            $id = DB::table('lead_contact_keys')->where(compact('type', 'value'))->value('lead_id');
            if ($id !== null) {
                $matches[$type] = $id;
            }
        }

        // Phone takes precedence if the form names two separately established contacts.
        $matched = $matches !== [];
        $lead = $matched ? Lead::findOrFail(reset($matches)) : Lead::create($data);
        foreach (array_diff_key($keys, $matches) as $type => $value) {
            DB::table('lead_contact_keys')->insert(['lead_id' => $lead->id, 'type' => $type, 'value' => $value]);
        }

        return [$lead, $matched];
    }

    public function contactKeys(array $data): array
    {
        $phone = preg_replace('/\D/', '', $data['phone'] ?? '');
        if (str_starts_with($phone, '00')) {
            $phone = substr($phone, 2);
        }
        if (str_starts_with($phone, '0') && strlen($phone) === 11) {
            $phone = '92'.substr($phone, 1);
        }

        return array_filter(['phone' => $phone, 'email' => strtolower(trim($data['email'] ?? ''))]);
    }
}
