<?php

namespace App\Http\Controllers;

use App\Domain\Customers\CustomerGroup;
use App\Domain\Identity\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerGroupController extends Controller
{
    public function index(): View
    {
        return view('admin.customer-groups.index', [
            'groups' => CustomerGroup::query()->withCount('members')->orderBy('name')->paginate(20),
        ]);
    }

    public function edit(CustomerGroup $group): Response
    {
        return response()->view('admin.customer-groups.edit', [
            'group' => $group,
            'members' => $group->members()->orderBy('users.id')->paginate(25, ['users.id', 'users.email', 'users.role']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, ?CustomerGroup $group = null): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('customer_groups')->ignore($group?->id)]]);
        $target = $group ?? new CustomerGroup;
        try {
            DB::transaction(function () use ($request, $target, $data) {
                $target->fill($data)->saveOrFail();
                $this->audit($request, $target, 'customer_group.saved');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Bu grup adı zaten kullanılıyor.']);
        }

        return to_route('admin.customer-groups.edit', $target)->with('notice', 'Müşteri grubu kaydedildi.');
    }

    public function addMember(Request $request, CustomerGroup $group): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        DB::transaction(function () use ($data, $request, $group) {
            $customer = User::query()->where('email', $data['email'])->where('role', Role::Customer->value)->lockForUpdate()->first();
            if ($customer === null) {
                throw ValidationException::withMessages(['email' => 'Bu e-posta ile kayıtlı bir müşteri bulunamadı.']);
            }

            $attached = $group->members()->syncWithoutDetaching([$customer->id]);
            if ($attached['attached'] !== []) {
                $this->audit($request, $group, 'customer_group.member_added', $customer->id);
            }
        }, 3);

        return to_route('admin.customer-groups.edit', $group)->with('notice', 'Grup üyeliği kaydedildi.');
    }

    public function removeMember(Request $request, CustomerGroup $group, User $member): RedirectResponse
    {
        DB::transaction(function () use ($request, $group, $member) {
            User::query()->lockForUpdate()->findOrFail($member->id);
            if ($group->members()->detach($member->id) > 0) {
                $this->audit($request, $group, 'customer_group.member_removed', $member->id);
            }
        }, 3);

        return to_route('admin.customer-groups.edit', $group)->with('notice', 'Grup üyeliği kaldırıldı.');
    }

    private function audit(Request $request, CustomerGroup $group, string $event, ?int $member = null): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()?->id, 'event' => $event,
            'context' => json_encode(['group_id' => $group->id, 'member_id' => $member], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
