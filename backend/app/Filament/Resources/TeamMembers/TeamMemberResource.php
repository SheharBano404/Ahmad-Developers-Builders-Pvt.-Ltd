<?php

namespace App\Filament\Resources\TeamMembers;

use App\Filament\Resources\ContentResource;
use App\Filament\Forms\ImageUpload;
use App\Models\TeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TeamMemberResource extends ContentResource
{
    protected static ?string $model = TeamMember::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            static::text('slug')->alphaDash()->unique(ignoreRecord: true),
            static::text('name'), static::text('role'), ImageUpload::field('photo'),
            static::area('caption')->required(false), static::position(), Toggle::make('visible')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
        ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }
}
