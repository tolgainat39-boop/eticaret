<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\CategoryTree;
use App\Domain\Catalog\Money;
use App\Domain\Catalog\Variant;
use App\Domain\Customers\CustomerGroup;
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
        $filters = $request->validate([
            'code' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,32}$/D'],
            'kind' => ['nullable', Rule::in(array_keys(Coupon::KINDS))],
            'status' => ['nullable', Rule::in(['enabled', 'disabled'])],
        ]);
        $code = $filters['code'] ?? null;
        $coupons = Coupon::query()
            ->when($code !== null, fn ($query) => $query->where('code', strtoupper($code ?? '')))
            ->when(isset($filters['kind']), fn ($query) => $query->where('kind', $filters['kind']))
            ->when(isset($filters['status']), fn ($query) => $query->where('enabled', $filters['status'] === 'enabled'))
            ->latest('id')->paginate(20)->withQueryString();

        $coupon = new Coupon;

        return view('admin.coupons.index', compact('coupons', 'filters', 'coupon') + $this->formOptions($coupon));
    }

    public function reviewStop(Request $request): View
    {
        $data = $request->validate([
            'coupons' => ['required', 'array', 'list', 'between:1,20'],
            'coupons.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],
        ], ['coupons.required' => 'Durdurmak için en az bir kupon seçin.']);

        $coupons = Coupon::query()->whereKey($data['coupons'])->orderBy('id')->get();
        if ($coupons->count() !== count($data['coupons'])) {
            throw ValidationException::withMessages(['coupons' => 'Seçimde artık bulunmayan bir kupon var. Listeyi yenileyin.']);
        }

        $token = (string) Str::uuid();
        $request->session()->put('coupon_stop_preview', [
            'token' => $token, 'ids' => $coupons->modelKeys(), 'actor' => $request->user()?->id,
        ]);

        return view('admin.coupons.review-stop', compact('coupons', 'token'));
    }

    public function stopSelected(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid'], 'confirmed' => ['accepted']]);
        $preview = $request->session()->get('coupon_stop_preview');
        if (! is_array($preview) || $preview['token'] !== $data['token'] || $preview['actor'] !== $request->user()?->id) {
            return to_route('admin.coupons')->withErrors(['coupons' => 'Onay artık geçerli değil. Kuponları yeniden seçin.']);
        }

        $count = DB::transaction(function () use ($request, $preview) {
            $activeIds = Coupon::query()->whereKey($preview['ids'])->where('enabled', true)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            if ($activeIds === []) {
                return 0;
            }

            $updated = Coupon::query()->whereKey($activeIds)->update(['enabled' => false]);
            DB::table('audit_logs')->insert([
                'user_id' => $request->user()?->id, 'event' => 'coupons.stopped',
                'context' => json_encode(['coupon_ids' => $activeIds], JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);

            return $updated;
        }, 3);
        $request->session()->forget('coupon_stop_preview');

        return to_route('admin.coupons')->with('notice', $count === 0 ? 'Seçilen kuponlar zaten pasif.' : $count.' kupon durduruldu.');
    }

    public function edit(Coupon $coupon): View
    {
        $usage = Order::usingCoupon($coupon->id)
            ->leftJoin('order_coupons as applied', fn ($join) => $join->on('applied.order_id', '=', 'orders.id')->where('applied.coupon_id', $coupon->id))
            ->select('orders.*')->selectRaw('COALESCE(applied.product_discount + applied.shipping_discount, orders.discount_minor) as coupon_savings')
            ->latest('orders.id')->paginate(20);

        return view('admin.coupons.edit', compact('coupon', 'usage') + ['customerEmail' => $coupon->customer_id === null ? null : User::query()->find($coupon->customer_id)?->email] + $this->formOptions($coupon));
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
            'maximum' => $money,
            'minimum_quantity' => ['nullable', 'integer', 'between:1,9999'],
            'include_skus' => ['nullable', 'string', 'max:8192'],
            'exclude_skus' => ['nullable', 'string', 'max:8192'],
            'include_categories' => ['nullable', 'array', 'list', 'max:100'],
            'include_categories.*' => ['bail', 'required', 'integer', 'distinct', 'exists:categories,id'],
            'exclude_categories' => ['nullable', 'array', 'list', 'max:100'],
            'exclude_categories.*' => ['bail', 'required', 'integer', 'distinct', 'exists:categories,id'],
            'maximum_discount' => $money,
            'limit_total' => ['nullable', 'integer', 'between:1,100000'],
            'limit_per_customer' => ['nullable', 'integer', 'between:1,100000'],
            'customer_group_id' => ['nullable', 'integer', 'exists:customer_groups,id'],
            'customer_email' => ['nullable', 'email', 'max:254', 'exists:users,email'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($request->filled('starts_at'), 'after:starts_at')],
            'enabled' => ['required', 'boolean'],
            'first_purchase_only' => ['sometimes', 'required', 'boolean'],
            'combinable' => ['sometimes', 'required', 'boolean'],
        ]);
        $value = match ($data['kind']) {
            'fixed' => Money::fromDecimal($data['fixed_value']),
            'percent' => (int) $data['percent'],
            default => 0,
        };
        if ($data['kind'] === 'fixed' && $value < 1) {
            throw ValidationException::withMessages(['fixed_value' => 'Sabit indirim sıfırdan büyük olmalıdır.']);
        }

        $minimum = Money::fromDecimal($data['minimum'] ?? '0');
        $maximum = isset($data['maximum']) ? Money::fromDecimal($data['maximum']) : null;
        if ($maximum !== null && $maximum < max(1, $minimum)) {
            throw ValidationException::withMessages(['maximum' => 'Üst sepet sınırı sıfırdan büyük ve alt sınıra eşit veya daha yüksek olmalıdır.']);
        }

        $rules = [
            'include_skus' => $this->variantIds($data['include_skus'] ?? '', 'include_skus'),
            'exclude_skus' => $this->variantIds($data['exclude_skus'] ?? '', 'exclude_skus'),
            'include_categories' => array_map('intval', $data['include_categories'] ?? []),
            'exclude_categories' => array_map('intval', $data['exclude_categories'] ?? []),
        ];

        try {
            $saved = DB::transaction(function () use ($coupon, $data, $value, $request, $rules, $minimum, $maximum) {
                $target = $coupon === null ? new Coupon : Coupon::query()->lockForUpdate()->findOrFail($coupon->id);
                if ($target->coupon_batch_id !== null
                    && (($data['code'] ?? $target->code) !== $target->code || (int) ($data['limit_total'] ?? 1) !== 1)) {
                    throw ValidationException::withMessages(['code' => 'Toplu üretilen kuponun kodu ve tek kullanım sınırı değiştirilemez.']);
                }

                $target->fill([
                    'code' => $data['code'] ?? $target->code ?? Str::upper(Str::random(16)),
                    'kind' => $data['kind'], 'value' => $value,
                    'minimum_minor' => $minimum, 'maximum_minor' => $maximum,
                    'minimum_quantity' => $data['minimum_quantity'] ?? null,
                    'product_rules' => array_filter($rules) ?: null,
                    'maximum_discount_minor' => isset($data['maximum_discount']) ? Money::fromDecimal($data['maximum_discount']) : null,
                    'limit_total' => $target->coupon_batch_id !== null ? 1 : ($data['limit_total'] ?? null), 'limit_per_customer' => $data['limit_per_customer'] ?? null,
                    'customer_id' => isset($data['customer_email']) ? User::query()->where('email', $data['customer_email'])->firstOrFail()->id : null,
                    'starts_at' => isset($data['starts_at']) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['starts_at'], 'Europe/Istanbul')?->utc() : null,
                    'ends_at' => isset($data['ends_at']) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['ends_at'], 'Europe/Istanbul')?->utc() : null,
                    'enabled' => (bool) $data['enabled'],
                    'customer_group_id' => array_key_exists('customer_group_id', $data) ? $data['customer_group_id'] : $target->customer_group_id,
                    'combinable' => (bool) ($data['combinable'] ?? $target->combinable),
                    'first_purchase_only' => (bool) ($data['first_purchase_only'] ?? $target->first_purchase_only),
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

    /** @return list<int> */
    private function variantIds(string $input, string $field): array
    {
        $skus = array_values(array_unique(preg_split('/[\s,]+/', strtoupper($input), -1, PREG_SPLIT_NO_EMPTY) ?: []));
        if (count($skus) > 100) {
            throw ValidationException::withMessages([$field => 'En fazla 100 SKU girebilirsiniz.']);
        }

        $variants = Variant::query()->whereIn('sku', $skus)->pluck('id', 'sku');
        $missing = array_diff($skus, $variants->keys()->all());
        if ($missing !== []) {
            throw ValidationException::withMessages([$field => 'Katalogda bulunmayan SKU var. Kodları kontrol edin.']);
        }

        return $variants->values()->all();
    }

    /** @return array<string, mixed> */
    private function formOptions(Coupon $coupon): array
    {
        $tree = CategoryTree::load();
        $rules = $coupon->product_rules ?? [];
        $included = $rules['include_skus'] ?? [];
        $excluded = $rules['exclude_skus'] ?? [];
        $skus = Variant::query()->whereKey(array_unique([...$included, ...$excluded]))->pluck('sku', 'id');

        return [
            'customerGroups' => CustomerGroup::query()->orderBy('name')->pluck('name', 'id'),
            'categories' => $tree->options()->mapWithKeys(fn ($category) => [$category->id => $tree->label($category->id)]),
            'includedSkus' => $skus->only($included)->implode(', '),
            'excludedSkus' => $skus->only($excluded)->implode(', '),
        ];
    }
}
