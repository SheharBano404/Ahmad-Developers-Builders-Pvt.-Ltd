<?php

use Database\Seeders\PortfolioPhotographySeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new PortfolioPhotographySeeder)->run(['kanal-adb-villa', '2-kanal-adb-royal-classic-villa']);
    }

    public function down(): void
    {
        // Gallery content can be edited in Filament after import.
    }
};
