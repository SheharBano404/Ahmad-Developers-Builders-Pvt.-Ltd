<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $user = new User($data);
            $user->active = $data['active'];
            $user->save();
            $user->assignRole(Role::findOrCreate($data['role'], 'web'));

            $user->syncPermissions($data['edit_prices'] ? ['prices.update'] : []);

            return $user;
        });
    }
}
