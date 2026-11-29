<?php

namespace App\Observers;

use App\Models\Activity;
use App\Models\CeoProfile;
use App\Models\Insight;
use App\Models\Project;
use App\Models\Property;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Support\UploadedImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContentObserver
{
    public const MODELS = [
        Property::class, Project::class, Service::class, Insight::class,
        TeamMember::class, CeoProfile::class, SiteSetting::class,
    ];

    public function created(Model $record): void
    {
        $this->log($record, 'created', ['after' => $record->attributesToArray()]);
    }

    public function updated(Model $record): void
    {
        $keys = array_diff(array_keys($record->getChanges()), ['updated_at']);
        $before = array_intersect_key($record->getOriginal(), array_flip($keys));
        $after = array_intersect_key($record->attributesToArray(), array_flip($keys));
        if ($keys !== []) {
            $this->log($record, 'updated', compact('before', 'after'));
            $this->cleanAfterCommit(array_diff(UploadedImage::paths($before), UploadedImage::paths($after)));
        }
    }

    public function deleted(Model $record): void
    {
        $this->log($record, 'deleted', ['before' => $record->attributesToArray()]);
        if (! in_array(SoftDeletes::class, class_uses_recursive($record), true) || $record->isForceDeleting()) {
            $this->cleanAfterCommit(UploadedImage::paths($record->attributesToArray()));
        }
    }

    private function log(Model $record, string $event, array $changes): void
    {
        if (auth()->check()) {
            Activity::create([
                'user_id' => auth()->id(),
                'event' => $event,
                'record_type' => class_basename($record),
                'record_id' => $record->getKey(),
                'changes' => $changes,
            ]);
        }
    }

    private function cleanAfterCommit(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        DB::afterCommit(function () use ($paths): void {
            foreach (self::MODELS as $model) {
                $query = $model::query();
                if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                    $query->withTrashed();
                }
                foreach ($query->lazyById() as $record) {
                    $paths = array_diff($paths, UploadedImage::paths($record->attributesToArray()));
                    if ($paths === []) {
                        return;
                    }
                }
            }
            Storage::disk('uploads')->delete(array_map('basename', $paths));
        });
    }
}
