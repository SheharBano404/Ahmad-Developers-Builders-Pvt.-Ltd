<?php

namespace Database\Seeders;

use App\Models\CeoProfile;
use App\Models\Insight;
use App\Models\Project;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PortfolioPhotographySeeder extends Seeder
{
    public function run(?array $projectSlugs = null): void
    {
        $photos = json_decode(file_get_contents(__DIR__.'/portfolio-photography.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($photos, $projectSlugs): void {
            $projects = $projectSlugs === null
                ? $photos['projects']
                : array_intersect_key($photos['projects'], array_flip($projectSlugs));

            foreach ($projects as $slug => $media) {
                $project = Project::where('slug', $slug)->first();
                if (! $project) {
                    continue;
                }

                $gallery = array_column($project->images, null, 'path');
                foreach ($media['gallery'] as $image) {
                    $gallery[$image['path']] ??= $image;
                }
                $project->update([
                    'image' => $project->image ?: $media['cover'],
                    'images' => array_values($gallery),
                ]);
            }

            if ($projectSlugs !== null) {
                return;
            }

            foreach ($photos['insights'] as $slug => $path) {
                Insight::where('slug', $slug)
                    ->where(fn ($query) => $query->whereNull('image')->orWhere('image', ''))
                    ->update(['image' => $path]);
            }

            CeoProfile::where('key', 'founder')
                ->where(fn ($query) => $query->whereNull('photo')->orWhere('photo', ''))
                ->update(['photo' => $photos['founder']]);
        });
    }
}
