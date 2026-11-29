<?php

namespace Tests\Feature;

use App\Models\CeoProfile;
use App\Models\Property;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_content_seeds_twice_without_overwriting_edits_or_restoring_records(): void
    {
        $this->seed();
        $property = Property::where('ref', 'ADB-HOME-01')->firstOrFail();
        $this->assertSame(0, $property->price_pkr);
        $this->assertNull($property->project_id);
        $this->assertSame('/adb/property-media/adb-home-01.webp', $property->images[0]['path']);
        $this->assertCount(1, $property->images);
        $this->assertCount(3, SiteSetting::firstOrFail()->content['approach']);
        $this->assertCount(3, CeoProfile::firstOrFail()->message);
        $this->assertSame('/adb/office.jpg', SiteSetting::firstOrFail()->content['images']['office']);

        $property->update(['price_pkr' => 12345678]);
        Property::where('ref', 'ADB-HOME-02')->delete();
        $this->seed();

        foreach (['properties' => 14, 'projects' => 5, 'team_members' => 18, 'services' => 8, 'insights' => 2, 'ceo_profiles' => 1, 'site_settings' => 1] as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertSame(12345678, $property->fresh()->price_pkr);
        $this->assertNull(Property::where('ref', 'ADB-HOME-02')->first());
    }
}
