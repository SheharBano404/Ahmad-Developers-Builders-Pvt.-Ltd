<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use DOMDocument;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return array_combine(User::STAFF_ROLES, array_map(fn ($role) => [$role], User::STAFF_ROLES));
    }

    #[DataProvider('roles')]
    public function test_staff_permissions_at_direct_urls(string $role): void
    {
        $this->seed();
        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user)->get('/admin')->assertOk();
        foreach (['/admin/users', '/admin/users/create', "/admin/users/{$user->id}/edit"] as $path) {
            $this->get($path)->assertStatus($role === 'super_admin' ? 200 : 403);
        }
    }

    public function test_guest_login_and_disabled_panel_access(): void
    {
        $this->seed();
        $this->get('/admin/login')->assertOk();
        $this->get('/admin/register')->assertNotFound();
        $this->get('/admin/users')->assertRedirect('/admin/login');
        $disabled = User::factory()->create(['active' => false])->assignRole('editor');
        $this->actingAs($disabled)->get('/admin')->assertForbidden();
    }

    public function test_invalid_login_credentials_show_above_remember_me(): void
    {
        $this->seed();
        $user = User::factory()->create(['password' => Hash::make('correct-password')])->assignRole('editor');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $message = __('filament-panels::auth/pages/login.messages.failed');

        foreach ([$user->email, 'missing@example.test'] as $email) {
            Livewire::test(Login::class)
                ->fillForm(['email' => $email, 'password' => 'wrong-password'])
                ->call('authenticate')
                ->assertHasErrors(['data.credentials'])
                ->assertHasNoErrors(['data.email', 'data.password'])
                ->assertSeeInOrder(['Password', $message, 'Remember me']);
        }
    }

    public function test_admin_avatars_use_white_email_initials_and_distinct_account_colors(): void
    {
        $this->seed();
        $users = User::factory()->count(3)->sequence(
            ['email' => 'sana@example.test'],
            ['email' => 'sidra@example.test'],
            ['email' => '0staff@example.test'],
        )->create()->each->assignRole('editor');

        $this->actingAs($users->first())->get('/admin')->assertOk()
            ->assertSee('data:image/svg+xml;base64,')
            ->assertDontSee('ui-avatars.com');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $colors = [];
        foreach (['S', 'S', '0'] as $index => $expected) {
            $url = Filament::getUserAvatarUrl($users[$index]);
            $svg = new DOMDocument;
            $this->assertTrue($svg->loadXML(base64_decode(explode(',', $url, 2)[1])));
            $text = $svg->getElementsByTagName('text')->item(0);
            $this->assertSame($expected, $text->textContent);
            $this->assertSame('#fff', $text->getAttribute('fill'));
            $colors[] = $svg->getElementsByTagName('rect')->item(0)->getAttribute('fill');
        }
        $this->assertCount(3, array_unique($colors));
    }

    public function test_super_admin_creates_an_editor_and_cannot_deactivate_last_admin(): void
    {
        $this->seed();
        $admin = User::factory()->create()->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Content editor',
                'email' => 'editor@example.test',
                'password' => 'my-long-test-password',
                'role' => 'editor',
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertTrue(User::whereEmail('editor@example.test')->firstOrFail()->hasRole('editor'));

        foreach ([['active' => false], ['role' => 'editor']] as $change) {
            Livewire::test(EditUser::class, ['record' => $admin->id])
                ->fillForm($change)
                ->call('save')
                ->assertHasFormErrors(['role']);
        }
        $this->assertTrue($admin->fresh()->active);
        $this->assertTrue($admin->fresh()->hasRole('super_admin'));
    }

    public function test_console_command_prompts_and_hashes_the_password(): void
    {
        $this->artisan('app:create-super-admin')
            ->expectsQuestion('Name', 'Administrator')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Password (at least 12 characters)', 'my-long-test-password')
            ->expectsQuestion('Confirm password', 'my-long-test-password')
            ->assertSuccessful();

        $admin = User::whereEmail('admin@example.test')->firstOrFail();
        $this->assertTrue($admin->hasRole('super_admin'));
        $this->assertTrue(Hash::check('my-long-test-password', $admin->password));
    }
}
