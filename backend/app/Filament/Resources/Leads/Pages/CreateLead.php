<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Services\LeadWorkflow;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(LeadWorkflow::class)->create(Filament::auth()->user(), $data);
    }

    protected function getRedirectUrl(): string
    {
        return LeadResource::getUrl('index');
    }
}
