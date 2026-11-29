<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use UnitEnum;

class LeadBoard extends Page
{
    protected string $view = 'filament.lead-board';

    protected static ?string $title = 'Lead board';

    protected static string | UnitEnum | null $navigationGroup = 'Sales';

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can('viewAny', Lead::class) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('table')->label('Table view')->url(fn () => LeadResource::getUrl())];
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);
        $query = Lead::visibleTo(Filament::auth()->user());
        $columns = [];
        foreach (Lead::STAGES as $stage => $label) {
            $leads = (clone $query)->where('stage', $stage)->with('assignee')->latest('id');
            $columns[$stage] = ['label' => $label, 'count' => (clone $leads)->count(), 'leads' => $leads->limit(25)->get()];
        }

        return compact('columns');
    }
}
