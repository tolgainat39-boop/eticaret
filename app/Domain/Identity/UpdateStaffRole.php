<?php

namespace App\Domain\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateStaffRole
{
    public function execute(User $actor, int $userId, Role $role): void
    {
        abort_unless($actor->hasPermission(Permission::ManageTeam), 403);
        abort_if($role === Role::Owner, 403);

        DB::transaction(function () use ($actor, $userId, $role) {
            $target = User::query()->lockForUpdate()->findOrFail($userId);
            abort_if($target->isOwner(), 403);

            if ($target->role === $role->value) {
                return;
            }

            if ($role !== Role::Customer && ! $target->hasVerifiedEmail()) {
                throw ValidationException::withMessages(['role' => 'Yetki vermeden önce hesabın e-posta adresi doğrulanmalıdır.']);
            }

            $oldRole = $target->role;
            $target->forceFill(['role' => $role->value])->saveOrFail();
            DB::table('audit_logs')->insert([
                'user_id' => $actor->id,
                'subject_user_id' => $target->id,
                'event' => 'team.role.updated',
                'context' => json_encode(['from' => $oldRole, 'to' => $role->value], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        });
    }
}
