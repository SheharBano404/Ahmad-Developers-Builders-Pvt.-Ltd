<?php

namespace App\Filament\Resources\SiteSettings;

use App\Filament\Resources\ContentResource;
use App\Filament\Forms\ImageUpload;
use App\Models\SiteSetting;
use App\Filament\Resources\SiteSettings\Pages\EditSiteSetting;
use App\Filament\Resources\SiteSettings\Pages\ListSiteSettings;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteSettingResource extends ContentResource
{
    protected static ?string $model = SiteSetting::class;

    protected static ?string $modelLabel = 'Website settings';

    protected static ?string $pluralModelLabel = 'Website settings';

    private const IMAGE_LABELS = [
        'office' => 'Office photo', 'contact' => 'Contact backdrop', 'footer' => 'Footer backdrop',
        'brand' => 'Brand mark', 'tourPoster' => 'Tour poster', 'introLogo' => 'Intro logo',
        'blueprint' => 'Blueprint', 'heroFinal' => 'Final hero image',
        'architectural-model' => 'Architectural model', 'foundation' => 'Foundation',
        'ground-floor' => 'Ground floor', 'structural-frame' => 'Structural frame',
        'exterior-shell' => 'Exterior shell',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            static::area('content.intro')->label('Company introduction'),
            static::area('content.vision')->label('Vision'), static::area('content.mission')->label('Mission'),
            static::area('content.companyHistory')->label('Company history'),
            static::area('content.coreValuesIntro')->label('Core values introduction'),
            static::area('content.teamIntro')->label('Team introduction'),
            static::area('content.footerTagline')->label('Footer tagline'),
            Repeater::make('content.coreValues')->label('Core values')->schema([static::text('title'), static::area('text')]),
            Repeater::make('content.approach')->label('ADB approach')->schema([static::text('title'), static::area('text')]),
            static::text('content.company.name')->label('Company name'),
            static::text('content.company.short')->label('Short name'),
            static::text('content.company.licence')->label('Licence'),
            static::text('content.company.email')->label('Office email')->email(),
            static::text('content.company.website')->label('Website'),
            static::text('content.company.address')->label('Office address'),
            static::text('content.company.phone')->label('Phone')->regex('/^[+0-9 ()-]{7,30}$/'),
            static::text('content.whatsapp')->label('WhatsApp number')->regex('/^[1-9][0-9]{7,14}$/'),
            static::text('content.company.instagram')->label('Instagram')->required(false)->url()->rules(['url:http,https']),
            static::text('content.company.facebook')->label('Facebook')->required(false)->url()->rules(['url:http,https']),
            static::text('content.facebookFallback')->label('Facebook search link')->required(false)->url()->rules(['url:http,https']),
            static::items('content.workingHours', 'Hours')->label('Working hours'),
            static::items('content.hero.headline', 'Headline line')->label('Hero headline')->minItems(1)->maxItems(2),
            static::text('content.hero.tagline')->label('Hero tagline'), static::area('content.hero.description')->label('Hero description'),
            ...array_map(fn ($label, $key) => ImageUpload::field('content.images.'.$key)->label($label),
                array_values(self::IMAGE_LABELS), array_keys(self::IMAGE_LABELS)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('key')->label('Settings')->formatStateUsing(fn () => 'Website settings'),
        ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSiteSettings::route('/'),
            'edit' => EditSiteSetting::route('/{record}/edit'),
        ];
    }
}
