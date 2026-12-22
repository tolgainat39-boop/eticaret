<?php

namespace App\Domain\Orders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class OrderSearch
{
    /** @return array<string, string|null> */
    public function filters(Request $request): array
    {
        return $request->validate([
            'number' => ['nullable', 'ulid'],
            'status' => ['nullable', Rule::in(array_keys(Order::STATUSES))],
            'payment_status' => ['nullable', Rule::in(array_keys(Order::PAYMENTS))],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'shipping_status' => ['nullable', Rule::in(array_keys(Order::SHIPPING))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
    }

    /**
     * @param  array<string, string|null>  $filters
     * @return Builder<Order>
     */
    public function query(array $filters): Builder
    {
        $query = Order::query();
        foreach ([
            'number' => 'id', 'status' => 'status', 'payment_status' => 'payment_status',
            'method' => 'payment_method', 'shipping_status' => 'shipping_status',
        ] as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $key === 'number' ? strtolower($filters[$key]) : $filters[$key]);
            }
        }

        if (isset($filters['from'])) {
            $query->where('created_at', '>=', Carbon::createFromFormat('!Y-m-d', $filters['from'], 'Europe/Istanbul')?->utc());
        }

        if (isset($filters['to'])) {
            $query->where('created_at', '<', Carbon::createFromFormat('!Y-m-d', $filters['to'], 'Europe/Istanbul')?->addDay()->utc());
        }

        return $query;
    }
}
