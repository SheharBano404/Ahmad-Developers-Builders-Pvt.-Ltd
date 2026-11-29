<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['password'], $data['remember_token'], $data['app_authentication_secret']);
        $data['role'] = $this->getRecord()->getRoleNames()->first();

        $data['edit_prices'] = $this->getRecord()->hasDirectPermission('prices.update');

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            // Serialize staff updates on the administrator role. SQLite serializes writes.
            $administrator = Role::where('name', 'super_admin')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $user = User::findOrFail($record->getKey());
            if ($user->active && $user->hasRole($administrator)
                && (! $data['active'] || $data['role'] !== 'super_admin')
                && User::role($administrator)->where('active', true)->count() === 1) {
                throw ValidationException::withMessages(['data.role' => 'Keep at least one active super administrator.']);
            }

            $user->fill($data);
            $user->active = $data['active'];
            $user->save();
            $user->syncRoles(Role::findOrCreate($data['role'], 'web'));

            $user->syncPermissions($data['edit_prices'] ? ['prices.update'] : []);

            return $user;
        }, 3);
    }
}
