<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SERVICES = [
        'town-planner',
        'town-developers',
        'consultant',
        'construction',
        'real-estate',
        'architect-2d-3d-designing',
        'interior-exterior-designing',
        'finishing-furnishing',
    ];

    public function up(): void
    {
        foreach (self::SERVICES as $slug) {
            DB::table('services')
                ->where('slug', $slug)
                ->where(fn ($query) => $query->whereNull('image')->orWhere('image', ''))
                ->update(['image' => $this->path($slug)]);
        }
    }

    public function down(): void
    {
        foreach (self::SERVICES as $slug) {
            DB::table('services')
                ->where('slug', $slug)
                ->where('image', $this->path($slug))
                ->update(['image' => null]);
        }
    }

    private function path(string $slug): string
    {
        return "/adb/services/{$slug}.webp";
    }
};
