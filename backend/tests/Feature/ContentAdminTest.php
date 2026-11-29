<?php

namespace Tests\Feature;

use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Models\Activity;
use App\Models\Property;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\UploadedImage;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ContentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_resources_enforce_role_permissions(): void
    {
        $this->seed();

        foreach (User::STAFF_ROLES as $role) {
            $user = User::factory()->create()->assignRole($role);
            $this->actingAs($user);
            foreach (['properties', 'projects', 'services', 'insights', 'team-members', 'ceo-profiles', 'site-settings'] as $resource) {
                $this->get("/admin/{$resource}")->assertStatus(in_array($role, ['super_admin', 'editor'], true) ? 200 : 403);
            }
            $this->get('/admin/activities')->assertStatus($role === 'super_admin' ? 200 : 403);
            $this->get('/admin/enquiries')->assertStatus(in_array($role, ['super_admin', 'sales_manager'], true) ? 200 : 403);
        }
    }

    public function test_price_permission_and_audit_log(): void
    {
        $this->seed();
        $editor = User::factory()->create()->assignRole('editor');
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $property = Property::firstOrFail();
        $before = $property->price_pkr;

        Livewire::test(EditProperty::class, ['record' => $property->id])
            ->set('data.price_pkr', 100)
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($before, $property->fresh()->price_pkr);

        $editor->givePermissionTo('prices.update');
        Livewire::test(EditProperty::class, ['record' => $property->id])
            ->fillForm(['price_pkr' => 100])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(100, $property->fresh()->price_pkr);
        $this->assertDatabaseHas(Activity::class, ['user_id' => $editor->id, 'record_id' => $property->id, 'event' => 'updated']);
    }

    public function test_admin_photo_upload_reencodes_and_preserves_original_assets(): void
    {
        Storage::fake('uploads');
        $this->seed();
        $this->actingAs(User::factory()->create()->assignRole('editor'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $team = TeamMember::firstOrFail();
        $original = $team->photo;

        Livewire::test(EditTeamMember::class, ['record' => $team->id])
            ->set('data.photo', [])
            ->set('data.photo', [UploadedFile::fake()->image('portrait.png')])
            ->call('save')
            ->assertHasNoFormErrors();

        $path = $team->fresh()->photo;
        $this->assertMatchesRegularExpression(UploadedImage::PATH_PATTERN, $path);
        Storage::disk('uploads')->assertExists(basename($path));
        $this->assertFileExists(base_path('../public'.$original));
    }

    public function test_disguised_script_is_rejected(): void
    {
        Storage::fake('uploads');

        try {
            UploadedImage::store(UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo 1;'), 'data.photo');
            $this->fail('The uploader accepted a non-image.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('data.photo', $error->errors());
        }
        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }
}
