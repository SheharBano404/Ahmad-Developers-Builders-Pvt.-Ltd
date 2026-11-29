<?php

namespace App\Filament\Resources\Activities;

use App\Models\Activity;
use App\Filament\Resources\Activities\Pages\ListActivities;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $navigationLabel = 'Change history';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('created_at')->dateTime(),
            TextEntry::make('user.name'),
            TextEntry::make('event'),
            TextEntry::make('record_type'),
            TextEntry::make('record_id'),
            TextEntry::make('changes')->state(fn (Activity $record) => json_encode($record->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->dateTime()->sortable(),
            TextColumn::make('user.name')->label('Changed by'),
            TextColumn::make('event')->searchable(),
            TextColumn::make('record_type')->searchable(),
            TextColumn::make('record_id')->searchable(),
        ])->defaultSort('created_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListActivities::route('/')];
    }
}
