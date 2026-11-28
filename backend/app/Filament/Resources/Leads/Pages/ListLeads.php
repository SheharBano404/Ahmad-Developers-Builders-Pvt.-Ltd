<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Pages\LeadBoard;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('board')->label('Board view')->url(fn () => LeadBoard::getUrl()),
            Action::make('export')->label('Download CSV')->url(fn () => route('leads.export'))
                ->visible(fn () => Filament::auth()->user()->can('manage', Lead::class)),
            CreateAction::make(),
        ];
    }
}
