<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Money;
use App\Domain\Orders\Order;
use App\Domain\Promotions\Coupon;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CouponAdminController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['code' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,32}$/D']]);
        $code = $data['code'] ?? null;
        $coupons = Coupon::query()
            ->when($code !== null, fn ($query) => $query->where('code', strtoupper($code ?? '')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.coupons.index', compact('coupons', 'code') + ['coupon' => new Coupon]);
    }

    public function edit(Coupon $coupon): View
    {
        $usage = Order::query()->where('coupon_id', $coupon->id)->latest('id')->paginate(20);

        return view('admin.coupons.edit', compact('coupon', 'usage') + ['customerEmail' => $coupon->customer_id === null ? null : User::query()->find($coupon->customer_id)?->email]);
    }

    public function save(Request $request, ?Coupon $coupon = null): RedirectResponse
    {
        $money = ['nullable', 'string', 'regex:/^\d{1,8}(?:[.,]\d{1,2})?$/D'];
        $request->merge(['code' => $request->filled('code') ? strtoupper($request->string('code')->toString()) : null]);
        $data = $request->validate([
            'code' => ['nullable', 'string', 'regex:/^[A-Z0-9_-]{4,32}$/D', Rule::unique('coupons')->ignore($coupon?->id)],
            'kind' => ['required', Rule::in(array_keys(Coupon::KINDS))],
            'fixed_value' => ['required_if:kind,fixed', ...$money],
            'percent' => ['required_if:kind,percent', 'nullable', 'integer', 'between:1,100'],
            'minimum' => $money,
            'maximum_discount' => $money,
            'limit_total' => ['nullable', 'integer', 'between:1,100000'],
            'limit_per_customer' => ['nullable', 'integer', 'between:1,100000'],
            'customer_email' => ['nullable', 'email', 'max:254', 'exists:users,email'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($request->filled('starts_at'), 'after:starts_at')],
            'enabled' => ['required', 'boolean'],
        ]);
        $value = match ($data['kind']) {
            'fixed' => Money::fromDecimal($data['fixed_value']),
            'percent' => (int) $data['percent'],
            default => 0,
        };
        if ($data['kind'] === 'fixed' && $value < 1) {
            throw ValidationException::withMessages(['fixed_value' => 'Sabit indirim sıfırdan büyük olmalıdır.']);
        }

        try {
            $saved = DB::transaction(function () use ($coupon, $data, $value, $request) {
                $target = $coupon === null ? new Coupon : Coupon::query()->lockForUpdate()->findOrFail($coupon->id);
                $target->fill([
                    'code' => $data['code'] ?? $target->code ?? Str::upper(Str::random(16)),
                    'kind' => $data['kind'], 'value' => $value,
                    'minimum_minor' => Money::fromDecimal($data['minimum'] ?? '0'),
                    'maximum_discount_minor' => isset($data['maximum_discount']) ? Money::fromDecimal($data['maximum_discount']) : null,
                    'limit_total' => $data['limit_total'] ?? null, 'limit_per_customer' => $data['limit_per_customer'] ?? null,
                    'customer_id' => isset($data['customer_email']) ? User::query()->where('email', $data['customer_email'])->firstOrFail()->id : null,
                    'starts_at' => isset($data['starts_at']) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['starts_at'], 'Europe/Istanbul')?->utc() : null,
                    'ends_at' => isset($data['ends_at']) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['ends_at'], 'Europe/Istanbul')?->utc() : null,
                    'enabled' => (bool) $data['enabled'],
                ])->saveOrFail();
                DB::table('audit_logs')->insert([
                    'user_id' => $request->user()?->id, 'event' => 'coupon.saved',
                    'context' => json_encode(['coupon_id' => $target->id], JSON_THROW_ON_ERROR), 'created_at' => now(),
                ]);

                return $target;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Bu kupon kodu zaten kullanılıyor.']);
        }

        return to_route('admin.coupons.edit', $saved)->with('notice', 'Kupon kaydedildi.');
    }
}
