<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Property;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WebsiteMediaSeeder extends Seeder
{
    public function run(): void
    {
        $media = json_decode(file_get_contents(__DIR__.'/website-media-2026-11.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($media): void {
            $settings = SiteSetting::where('key', 'website')->first();
            if (! $settings) {
                return;
            }

            $content = $settings->content;
            $approach = array_values(array_filter($content['approach'] ?? [], fn (array $tile) =>
                trim($tile['title'] ?? '') !== '{t}' && trim($tile['text'] ?? '') !== '{d}'
            ));
            if ($approach !== ($content['approach'] ?? [])) {
                $content['approach'] = $approach;
                $settings->update(['content' => $content]);
            }

            $heights = Project::where('slug', 'adb-heights')->first();
            if ($heights) {
                $gallery = array_column($heights->images, null, 'path');
                foreach ($media['heights']['images'] as $image) {
                    $gallery[$image['path']] ??= $image;
                }
                $heights->update([
                    'image' => $heights->image === '/adb/heights.jpg' || ! $heights->image
                        ? $media['heights']['cover']
                        : $heights->image,
                    'images' => array_values($gallery),
                ]);
            }

            foreach ($media['homes'] as $home) {
                Property::withTrashed()->firstOrCreate(['slug' => $home['slug']], [
                    ...$home,
                    'location' => 'Location on request',
                    'category' => 'House',
                    'status' => 'Enquire for availability',
                    'description' => 'Contact ADB for pricing and specifications for this home.',
                    'price_pkr' => 0,
                    'published' => true,
                    'is_sample' => false,
                    'specs' => [],
                    'videos' => [],
                ]);
            }

            Property::whereIn('slug', ['adb-heights-type-a', 'adb-heights-type-b', 'adb-heights-type-c'])
                ->where('is_sample', true)
                ->update(['published' => false]);
        });
    }
}
