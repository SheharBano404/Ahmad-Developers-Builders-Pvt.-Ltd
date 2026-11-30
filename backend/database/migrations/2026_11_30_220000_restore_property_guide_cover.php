<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('insights')
            ->where('slug', 'reading-a-property-gallery')
            ->where('image', '/adb/portfolio/insight-finished-home.webp')
            ->update(['image' => '/adb/portfolio/insight-property-gallery.webp']);
    }

    public function down(): void
    {
        // The cover can be updated in Filament.
    }
};
