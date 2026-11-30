<?php

use Database\Seeders\PortfolioPhotographySeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new PortfolioPhotographySeeder)->run();
    }

    public function down(): void
    {
        // Gallery content can be edited in Filament after import.
    }
};
