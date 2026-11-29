<?php

namespace App\Filament\Resources;

use App\Filament\Forms\ImageUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;

abstract class ContentResource extends Resource
{
    protected static string | \UnitEnum | null $navigationGroup = 'Website content';

    protected static function text(string $field): TextInput
    {
        return TextInput::make($field)->required()->maxLength(255);
    }

    protected static function area(string $field): Textarea
    {
        return Textarea::make($field)->required()->maxLength(12000)->columnSpanFull();
    }

    protected static function position(): TextInput
    {
        return TextInput::make('position')->label('Display order')->integer()->minValue(0)->maxValue(100000)->default(0)->required();
    }

    protected static function gallery(string $field): Repeater
    {
        return Repeater::make($field)->label('Photo gallery')->defaultItems(0)
            ->schema([ImageUpload::field('path')->required(), self::text('caption')->required(false)])->columnSpanFull();
    }

    protected static function items(string $field, string $label): Repeater
    {
        return Repeater::make($field)->simple(self::area('value')->label($label))->defaultItems(0)->columnSpanFull();
    }
}
