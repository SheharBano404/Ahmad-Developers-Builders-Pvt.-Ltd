<?php

namespace Database\Seeders;

use App\Models\CeoProfile;
use App\Models\Insight;
use App\Models\Project;
use App\Models\Property;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        $content = json_decode(file_get_contents(__DIR__.'/site-content.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($content): void {
            if (SiteSetting::where('key', 'website')->exists()) {
                return;
            }

            foreach ($content['projects'] as $project) {
                Project::withTrashed()->firstOrCreate(['slug' => $project['slug']], $project);
            }
            foreach ($content['properties'] as $property) {
                $property['project_id'] = Project::withTrashed()->where('slug', $property['project'])->value('id');
                unset($property['project']);
                Property::withTrashed()->firstOrCreate(['slug' => $property['slug']], $property);
            }
            foreach (['services' => Service::class, 'insights' => Insight::class, 'team' => TeamMember::class] as $key => $model) {
                foreach ($content[$key] as $item) {
                    $model::firstOrCreate(['slug' => $item['slug']], $item);
                }
            }
            CeoProfile::firstOrCreate(['key' => 'founder'], $content['ceo']);
            SiteSetting::firstOrCreate(['key' => 'website'], ['content' => $content['settings']]);
            (new WebsiteMediaSeeder)->run();
            (new PortfolioPhotographySeeder)->run();
            (new InsightGallerySeeder)->run();
        });
    }
}
