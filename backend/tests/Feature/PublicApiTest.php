<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Insight;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Property;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = [
        'name' => 'A customer', 'phone' => '0325 1234567', 'email' => 'first@example.test',
        'message' => 'I would like more information on this home.',
        'propertyId' => 'adb-home-01',
    ];

    public function test_public_content_endpoints_preserve_shape_and_hide_unpublished_records(): void
    {
        $this->seed();
        $project = Project::where('slug', 'adb-100-homes')->firstOrFail();
        Property::where('slug', 'adb-home-01')->update(['project_id' => $project->id]);
        Property::where('slug', 'adb-home-02')->update(['published' => false]);
        $project->update(['published' => false]);
        Insight::where('slug', 'reading-a-property-gallery')->update(['published' => false]);
        TeamMember::where('slug', 'team-18')->update(['visible' => false]);
        foreach (['properties' => 10, 'projects' => 4, 'insights' => 1, 'services' => 8, 'team' => 17] as $collection => $count) {
            $this->getJson('/api/'.$collection)->assertOk()->assertJsonCount($count);
        }

        $this->getJson('/api/properties/adb-home-01')->assertOk()->assertJsonPath('pricePKR', 0)
            ->assertJsonPath('projectId', null)->assertJsonPath('isSample', false)
            ->assertJsonPath('images.0', '/adb/property-media/adb-home-01.webp')->assertJsonCount(1, 'images');
        $this->getJson('/api/properties/adb-home-02')->assertNotFound();
        $this->getJson('/api/properties/adb-heights-type-a')->assertNotFound();
        $this->getJson('/api/projects/adb-100-homes')->assertNotFound();
        $this->getJson('/api/projects/adb-heights')->assertOk()
            ->assertJsonPath('image', '/adb/property-media/adb-heights-exterior.webp')->assertJsonCount(2, 'images');
        $this->getJson('/api/insights/reading-a-property-gallery')->assertNotFound();
        $this->getJson('/api/insights/exploring-the-adb-portfolio')->assertOk();
        $this->getJson('/api/settings')->assertOk()->assertJsonStructure(['vision', 'mission']);
        $this->getJson('/api/services')->assertOk()
            ->assertJsonPath('0.2', '/adb/services/town-planner.webp')
            ->assertJsonPath('7.2', '/adb/services/finishing-furnishing.webp');
        $this->getJson('/api/ceo')->assertOk()->assertJsonCount(3, 'message');
        $this->getJson('/api/content')->assertOk()->assertJsonCount(10, 'properties');
        $this->getJson('/api/enquiries')->assertStatus(405);
        $this->getJson('/api/users')->assertNotFound();
    }

    public function test_enquiries_match_phone_and_email_and_keep_every_message(): void
    {
        $this->seed();
        $this->postJson('/api/enquiries', self::FORM)->assertCreated()->assertExactJson(['received' => true]);
        $this->postJson('/api/enquiries', array_replace(self::FORM, ['phone' => '+92 (325) 1234567', 'email' => 'second@example.test']))->assertCreated();
        $this->postJson('/api/enquiries', array_replace(self::FORM, ['phone' => null, 'email' => 'SECOND@example.test']))->assertCreated();

        $this->assertDatabaseCount(Lead::class, 1);
        $this->assertDatabaseCount(Enquiry::class, 3);
        $lead = Lead::firstOrFail();
        $this->assertSame('adb-home-01', $lead->property->slug);
        $this->assertNull($lead->project);
        $this->assertSame(['website_enquiry', 'repeat_enquiry', 'repeat_enquiry'], $lead->events()->orderBy('id')->pluck('type')->all());
    }

    public function test_validation_honeypot_and_rate_limit(): void
    {
        $this->postJson('/api/enquiries', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'phone', 'message']);
        $this->postJson('/api/enquiries', [...self::FORM, 'website' => 'spam'])->assertCreated();
        $this->assertDatabaseCount(Enquiry::class, 0);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/enquiries', self::FORM)->assertCreated();
        }
        $this->postJson('/api/enquiries', self::FORM)->assertTooManyRequests();
    }

    public function test_email_failure_keeps_enquiry_and_lead(): void
    {
        config(['mail.enquiry_to' => 'office@example.test']);
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Mail unavailable'));
        $this->postJson('/api/enquiries', self::FORM)->assertCreated();
        $this->assertDatabaseCount(Enquiry::class, 1);
        $this->assertDatabaseCount(Lead::class, 1);
    }
}
