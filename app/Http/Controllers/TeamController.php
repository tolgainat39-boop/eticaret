<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Role;
use App\Domain\Identity\UpdateStaffRole;
use App\Http\Requests\UpdateTeamRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['email' => ['nullable', 'email', 'max:255']]);
        $email = $data['email'] ?? null;
        $users = User::query()
            ->where('role', '!=', Role::Owner->value)
            ->when($email === null, fn ($query) => $query->where('role', '!=', Role::Customer->value))
            ->when($email !== null, fn ($query) => $query->where('email', strtolower($email ?? '')))
            ->orderBy('email')
            ->paginate(20)
            ->withQueryString();

        return view('admin.team', ['users' => $users, 'roles' => Role::assignable(), 'email' => $email]);
    }

    public function update(UpdateTeamRoleRequest $request, User $user, UpdateStaffRole $service): RedirectResponse
    {
        $actor = $request->user();
        $role = $request->enum('role', Role::class);
        abort_unless($actor instanceof User && $role instanceof Role, 403);

        $service->execute($actor, $user->id, $role);

        return to_route('admin.team', ['email' => $user->email])->with('notice', 'Hesap rolü kaydedildi.');
    }
}
