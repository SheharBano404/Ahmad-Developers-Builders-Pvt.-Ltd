<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\ContentResource;
use App\Filament\Forms\ImageUpload;
use App\Models\Service;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Services\Pages\CreateService;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServiceResource extends ContentResource
{
    protected static ?string $model = Service::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            static::text('slug')->alphaDash()->unique(ignoreRecord: true),
            static::text('title'), static::area('description'), ImageUpload::field('image'),
            static::position(), Toggle::make('published'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->searchable()->sortable(),
        ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
