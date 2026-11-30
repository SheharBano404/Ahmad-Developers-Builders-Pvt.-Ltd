<?php

namespace Database\Seeders;

use App\Models\Insight;
use Illuminate\Database\Seeder;

class InsightGallerySeeder extends Seeder
{
    private const PORTFOLIO = [
        'adb-regal-city-office' => 'ADB office exterior at Regal City',
        'regal-city-entrance' => 'Regal City’s main entrance arch',
        'regal-city-park' => 'Aerial view of the landscaped park',
        'regal-city-boulevard' => 'Landscaped median along the main boulevard',
        'regal-city-roundabout' => 'Aerial view of the roundabout and its connecting streets',
        'adb-homes-boulevard' => 'Aerial view of homes and shops along the boulevard',
        'royal-classic-villa' => 'Stone exterior of the 2 Kanal Royal Classic Villa',
        'royal-classic-villa-corner' => 'Corner elevation and landscaping of the 2 Kanal villa',
        'one-kanal-villa-elevation' => '3D elevation of the 1 Kanal Villa',
        'one-kanal-villa-front' => 'Street-facing 3D elevation of the 1 Kanal Villa',
    ];

    private const HOMES = [
        'adb-home-01' => 'A front view showing the driveway and the full width of the house',
        'adb-home-02' => 'Arched balcony openings and the street entrance',
        'adb-home-03' => 'The entrance and balcony viewed together from the street',
        'adb-home-04' => 'An angled view showing the facade and gated approach',
        'adb-home-05' => 'Facade cladding, balcony rail and entry gate',
        'adb-home-06' => 'Driveway paving and the covered upper balcony',
        'adb-home-07' => 'An angled view of the front lawn and garage entrance',
        'adb-home-08' => 'Vertical facade details and the upper balcony',
        'adb-home-09' => 'Front gate, boundary lights and arched upper windows',
        'adb-home-10' => 'Recessed balcony, entry gate and front garden',
    ];

    public function run(): void
    {
        $galleries = [
            'exploring-the-adb-portfolio' => $this->photos('portfolio', self::PORTFOLIO),
            'reading-a-property-gallery' => $this->photos('property-media', self::HOMES),
        ];

        foreach (Insight::whereIn('slug', array_keys($galleries))->get() as $insight) {
            $saved = array_column($insight->gallery ?? [], null, 'path');
            $photos = $galleries[$insight->slug];
            $replaced = '/adb/portfolio/regal-city-construction.webp';
            $gallery = array_replace($photos, array_intersect_key($saved, $photos));
            $gallery += array_diff_key($saved, $photos, [$replaced => true]);

            $updates = ['gallery' => array_values($gallery)];
            if ($insight->slug === 'reading-a-property-gallery'
                && (! $insight->image || $insight->image === '/adb/portfolio/insight-finished-home.webp')) {
                $updates['image'] = '/adb/portfolio/insight-property-gallery.webp';
            }

            $insight->update($updates);
        }
    }

    private function photos(string $folder, array $captions): array
    {
        $photos = [];
        foreach ($captions as $name => $caption) {
            $path = "/adb/{$folder}/{$name}.webp";
            $photos[$path] = ['path' => $path, 'caption' => $caption];
        }

        return $photos;
    }
}
