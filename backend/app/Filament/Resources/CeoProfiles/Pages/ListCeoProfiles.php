<?php

namespace App\Filament\Resources\CeoProfiles\Pages;

use App\Filament\Resources\CeoProfiles\CeoProfileResource;
use Filament\Resources\Pages\ListRecords;

class ListCeoProfiles extends ListRecords
{
    protected static string $resource = CeoProfileResource::class;
}
