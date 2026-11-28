<?php

namespace App\Filament\Resources\Enquiries;

use App\Models\Enquiry;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EnquiryResource extends Resource
{
    protected static ?string $model = Enquiry::class;

    protected static ?string $navigationLabel = 'Website enquiries';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('created_at')->dateTime(),
            TextEntry::make('name'),
            TextEntry::make('phone'),
            TextEntry::make('email'),
            TextEntry::make('subject'),
            TextEntry::make('message')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->dateTime()->sortable(),
            TextColumn::make('name')->searchable(),
            TextColumn::make('phone')->searchable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('subject')->searchable(),
        ])->defaultSort('created_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListEnquiries::route('/')];
    }
}
