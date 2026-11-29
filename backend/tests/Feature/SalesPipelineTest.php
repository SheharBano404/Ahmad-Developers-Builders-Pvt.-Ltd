<?php

namespace Tests\Feature;

use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Models\Lead;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_website_enquiry_can_be_assigned_and_worked_to_won(): void
    {
        $this->seed();
        $this->postJson('/api/enquiries', [
            'name' => 'Website customer', 'email' => 'web@example.test', 'message' => 'Please call me about the villa.',
        ])->assertCreated();
        $lead = Lead::firstOrFail();
        $manager = User::factory()->create()->assignRole('sales_manager');
        $sales = User::factory()->create()->assignRole('sales');
        $other = User::factory()->create()->assignRole('sales');

        $this->actingAs($manager);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditLead::class, ['record' => $lead->id])->fillForm([
            'assignee_id' => $sales->id, 'stage' => 'contacted', 'query_status' => 'waiting_on_customer',
            'next_follow_up' => today()->toDateString(),
        ])->call('save')->assertHasNoFormErrors();
        $this->assertEquals($sales->id, $lead->fresh()->assignee_id);
        $this->get('/admin/sales-dashboard')->assertOk()->assertSee('Due today (1)');

        $this->actingAs($sales);
        Livewire::test(EditLead::class, ['record' => $lead->id])
            ->callAction('logContact', data: ['type' => 'call', 'body' => 'Customer confirmed their interest.'])
            ->fillForm(['stage' => 'won', 'query_status' => 'resolved'])
            ->set('data.assignee_id', $other->id)
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas(Lead::class, ['id' => $lead->id, 'stage' => 'won', 'assignee_id' => $sales->id]);
        $this->assertTrue($lead->events()->where('type', 'call')->exists());
        $this->assertTrue($lead->events()->where('type', 'stage')->where('body', 'Contacted → Won')->exists());

        $this->actingAs($other)->get('/admin/leads')->assertOk()->assertDontSee('Website customer');
        $this->get('/admin/lead-board')->assertOk()->assertDontSee('Website customer');
        $this->get("/admin/leads/{$lead->id}/edit")->assertNotFound();
        $this->get('/admin/leads/export.csv')->assertForbidden();
        $this->get('/admin/sales-dashboard')->assertForbidden();
    }

    public function test_staff_manual_entry_and_lost_validation(): void
    {
        $this->seed();
        $sales = User::factory()->create()->assignRole('sales');
        $this->actingAs($sales);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(CreateLead::class)->fillForm([
            'name' => 'Walk-in customer', 'phone' => '0333 1234567', 'source' => 'walk_in', 'note' => 'Asked about plots.',
        ])->call('create')->assertHasNoFormErrors();
        $lead = Lead::firstOrFail();
        $this->assertEquals($sales->id, $lead->assignee_id);

        Livewire::test(EditLead::class, ['record' => $lead->id])->fillForm(['stage' => 'lost'])->call('save')
            ->assertHasFormErrors(['lost_reason' => 'required']);
        $this->assertSame('new', $lead->fresh()->stage);

        Livewire::test(EditLead::class, ['record' => $lead->id])->fillForm(['stage' => 'lost', 'lost_reason' => 'Budget changed'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('Budget changed', $lead->fresh()->lost_reason);
    }

    public function test_csv_permissions_and_formula_protection(): void
    {
        $this->seed();
        Lead::create(['name' => '=2+2', 'phone' => '+923331234567', 'source' => 'phone']);
        $this->get('/admin/leads/export.csv')->assertRedirect('/admin/login');
        foreach (User::STAFF_ROLES as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role));
            $response = $this->get('/admin/leads/export.csv');
            if (in_array($role, ['super_admin', 'sales_manager'], true)) {
                $response->assertOk()->assertDownload('adb-leads.csv');
                $this->assertStringContainsString("'=2+2,'+923331234567", $response->streamedContent());
            } else {
                $response->assertForbidden();
            }
        }
        $editor = User::factory()->create()->assignRole('editor');
        $this->actingAs($editor)->get('/admin/leads')->assertForbidden();
        $this->get('/admin/lead-board')->assertForbidden();
        $this->get('/admin/leads/create')->assertForbidden();
    }
}
