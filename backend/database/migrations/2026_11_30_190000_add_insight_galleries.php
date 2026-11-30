<?php

use Database\Seeders\InsightGallerySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insights', function (Blueprint $table): void {
            $table->json('gallery')->nullable();
        });

        (new InsightGallerySeeder)->run();
    }

    public function down(): void
    {
        Schema::table('insights', function (Blueprint $table): void {
            $table->dropColumn('gallery');
        });
    }
};
