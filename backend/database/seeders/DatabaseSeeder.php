<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::STAFF_ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        $this->call(SiteContentSeeder::class);
    }
}
