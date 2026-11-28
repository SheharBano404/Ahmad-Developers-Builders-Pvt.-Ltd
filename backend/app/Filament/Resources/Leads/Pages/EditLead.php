<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Services\LeadWorkflow;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class EditLead extends EditRecord
{
    protected static string $resource = LeadResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(LeadWorkflow::class)->update(Filament::auth()->user(), $record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('logContact')->label('Add timeline entry')->schema([
                Select::make('type')->options(['note' => 'Note', 'call' => 'Call', 'reply' => 'Reply'])->required(),
                Textarea::make('body')->label('Details')->required()->maxLength(5000),
            ])->action(fn (array $data) => app(LeadWorkflow::class)->note(Filament::auth()->user(), $this->getRecord(), $data)),
        ];
    }

    public function getFooter(): ?View
    {
        $record = $this->getRecord()->fresh();
        Gate::authorize('view', $record);

        return view('filament.lead-timeline', [
            'events' => $record->events()->with(['user', 'enquiry'])->latest('id')->paginate(25, pageName: 'timelinePage'),
        ]);
    }
}
