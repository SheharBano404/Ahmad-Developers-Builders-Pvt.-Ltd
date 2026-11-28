<?php

namespace App\Filament\Resources\Properties;

use App\Filament\Resources\ContentResource;
use App\Models\Property;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Properties\Pages\CreateProperty;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PropertyResource extends ContentResource
{
    protected static ?string $model = Property::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            static::text('slug')->alphaDash()->unique(ignoreRecord: true),
            static::text('ref')->label('Reference')->unique(ignoreRecord: true), static::text('name'),
            static::text('location'), static::text('category'), static::text('status'),
            static::area('description'),
            Select::make('project_id')->label('Project')->relationship('project', 'name')->searchable()->preload(),
            TextInput::make('price_pkr')->label('Price (PKR)')->prefix('Rs.')->integer()->minValue(0)
                ->maxValue(9007199254740991)->default(0)->required()
                ->disabled(fn () => ! static::canChangePrices()),
            Repeater::make('specs')->schema([static::text('label'), static::text('value')])->columns(2)->defaultItems(0),
            static::gallery('images'),
            Repeater::make('videos')->schema([static::text('url')->url()->rules(['url:http,https'])])->defaultItems(0),
            Toggle::make('featured'), Toggle::make('is_sample')->label('Sample listing'),
            Toggle::make('published'), static::position(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('price_pkr')->label('Price (PKR)')->numeric()->prefix('Rs. ')->sortable(),
        ])->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProperties::route('/'),
            'create' => CreateProperty::route('/create'),
            'edit' => EditProperty::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withTrashed();
    }

    public static function canChangePrices(): bool
    {
        $actor = \Filament\Facades\Filament::auth()->user();

        return $actor->hasRole('super_admin') || $actor->can('prices.update');
    }
}
