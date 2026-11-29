<?php

use Database\Seeders\WebsiteMediaSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new WebsiteMediaSeeder)->run();
    }

    public function down(): void
    {
        // Published content can be edited through Filament after this import.
    }
};
