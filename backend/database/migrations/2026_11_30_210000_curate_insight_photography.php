<?php

use Database\Seeders\InsightGallerySeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new InsightGallerySeeder)->run();
    }

    public function down(): void
    {
        // Editorial content can be updated in Filament.
    }
};
