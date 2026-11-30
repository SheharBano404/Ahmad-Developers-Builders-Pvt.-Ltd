<?php

namespace App\Filament\Resources\Insights;

use App\Filament\Resources\ContentResource;
use App\Filament\Forms\ImageUpload;
use App\Models\Insight;
use App\Filament\Resources\Insights\Pages\EditInsight;
use App\Filament\Resources\Insights\Pages\ListInsights;
use App\Filament\Resources\Insights\Pages\CreateInsight;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InsightResource extends ContentResource
{
    protected static ?string $model = Insight::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            static::text('slug')->alphaDash()->unique(ignoreRecord: true),
            static::text('title'), static::text('category'), static::area('text')->label('Article'),
            ImageUpload::field('image')->label('Cover image'), static::gallery('gallery'),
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
            'index' => ListInsights::route('/'),
            'create' => CreateInsight::route('/create'),
            'edit' => EditInsight::route('/{record}/edit'),
        ];
    }
}
