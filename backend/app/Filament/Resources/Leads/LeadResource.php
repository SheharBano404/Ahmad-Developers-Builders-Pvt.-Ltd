<?php

namespace App\Filament\Resources\Leads;

use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use UnitEnum;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string | UnitEnum | null $navigationGroup = 'Sales';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(Filament::auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->minLength(2)->maxLength(120),
            TextInput::make('phone')->tel()->maxLength(30)->requiredWithout('email')
                ->regex('/^\+?(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*$)[0-9 ()-]+$/D'),
            TextInput::make('email')->email()->maxLength(254)->requiredWithout('phone'),
            Select::make('source')->options(fn (string $operation) => $operation === 'create' ? Arr::except(Lead::SOURCES, ['website']) : Lead::SOURCES)
                ->required()->disabledOn('edit'),
            Select::make('property_id')->label('Interested property')->relationship('property', 'name')->searchable(),
            Select::make('project_id')->label('Interested project')->relationship('project', 'name')->searchable(),
            TextInput::make('budget_pkr')->label('Budget (PKR)')->prefix('Rs.')->integer()->minValue(0)->maxValue(9007199254740991),
            Select::make('assignee_id')->label('Assigned to')
                ->options(fn (?Lead $record) => static::assignees($record?->assignee_id))
                ->searchable()->visible(fn () => Filament::auth()->user()->can('manage', Lead::class)),
            DatePicker::make('next_follow_up')->label('Next follow-up'),
            Select::make('stage')->options(Lead::STAGES)->required()->live()->visibleOn('edit'),
            Select::make('query_status')->options(Lead::QUERY_STATUSES)->required()->visibleOn('edit'),
            Textarea::make('lost_reason')->label('Reason for loss')->maxLength(2000)
                ->visible(fn (Get $get, string $operation) => $operation === 'edit' && $get('stage') === 'lost')->required(),
            Textarea::make('note')->label('Initial note')->maxLength(5000)->visibleOn('create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('phone')->searchable(),
            TextColumn::make('email')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('stage')->formatStateUsing(fn (string $state) => Lead::STAGES[$state])->badge()->sortable(),
            TextColumn::make('source')->formatStateUsing(fn (string $state) => Lead::SOURCES[$state]),
            TextColumn::make('query_status')->formatStateUsing(fn (string $state) => Lead::QUERY_STATUSES[$state])->badge(),
            TextColumn::make('assignee.name')->label('Assigned to'),
            TextColumn::make('next_follow_up')->label('Next follow-up')->date()->sortable(),
        ])->filters([
            SelectFilter::make('stage')->options(Lead::STAGES),
            SelectFilter::make('source')->options(Lead::SOURCES),
            SelectFilter::make('query_status')->options(Lead::QUERY_STATUSES),
            SelectFilter::make('assignee_id')->label('Assigned to')->options(fn () => static::assignees())
                ->visible(fn () => Filament::auth()->user()->can('manage', Lead::class)),
            SelectFilter::make('follow_up')->label('Follow-up')->options(['overdue' => 'Overdue', 'today' => 'Due today'])
                ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                    'overdue' => $query->pendingFollowUp()->whereDate('next_follow_up', '<', today()->toDateString()),
                    'today' => $query->pendingFollowUp()->whereDate('next_follow_up', today()->toDateString()),
                    default => $query,
                }),
        ])->defaultSort('created_at', 'desc')->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'create' => CreateLead::route('/create'),
            'edit' => EditLead::route('/{record}/edit'),
        ];
    }

    private static function assignees(?int $current = null): array
    {
        return User::query()->where(function (Builder $query) use ($current) {
            $query->role(['sales', 'sales_manager'])->where('active', true);
            if ($current !== null) {
                $query->orWhereKey($current);
            }
        })->orderBy('name')->pluck('name', 'id')->all();
    }
}
