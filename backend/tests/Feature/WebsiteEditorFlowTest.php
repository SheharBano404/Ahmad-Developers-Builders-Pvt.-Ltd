<?php

namespace Tests\Feature;

use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\SiteSettings\Pages\EditSiteSetting;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WebsiteEditorFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_vision_and_price_are_visible_in_public_content(): void
    {
        $this->seed();
        $editor = User::factory()->create()->assignRole('editor');
        $editor->givePermissionTo('prices.update');
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(EditSiteSetting::class, ['record' => SiteSetting::firstOrFail()->id])
            ->fillForm(['content.vision' => 'A verified vision for ADB.'])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(EditProperty::class, ['record' => Property::where('published', true)->orderBy('position')->firstOrFail()->id])
            ->fillForm(['price_pkr' => 7654321])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->getJson('/api/content')->assertOk()
            ->assertJsonPath('settings.vision', 'A verified vision for ADB.')
            ->assertJsonPath('properties.0.pricePKR', 7654321);
    }
}
