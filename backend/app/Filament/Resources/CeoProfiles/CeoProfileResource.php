<?php

namespace App\Filament\Resources\CeoProfiles;

use App\Filament\Resources\ContentResource;
use App\Filament\Forms\ImageUpload;
use App\Models\CeoProfile;
use App\Filament\Resources\CeoProfiles\Pages\EditCeoProfile;
use App\Filament\Resources\CeoProfiles\Pages\ListCeoProfiles;
use Filament\Actions\EditAction;

use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CeoProfileResource extends ContentResource
{
    protected static ?string $model = CeoProfile::class;

    protected static ?string $modelLabel = 'CEO profile';

    protected static ?string $pluralModelLabel = 'CEO profile';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            static::text('name'), static::text('title'), ImageUpload::field('photo'),
            static::gallery('gallery'), static::items('message', 'Paragraph'),
            static::area('teaser')->helperText('Use {name} where the CEO name should appear.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
        ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCeoProfiles::route('/'),
            'edit' => EditCeoProfile::route('/{record}/edit'),
        ];
    }
}
