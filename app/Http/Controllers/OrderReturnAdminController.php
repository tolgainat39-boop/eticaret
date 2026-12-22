<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Money;
use App\Domain\Orders\ManageReturns;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderReturn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderReturnAdminController extends Controller
{
    public function receive(Request $request, Order $order, OrderReturn $return, ManageReturns $returns): RedirectResponse
    {
        Gate::authorize('fulfil-orders');
        $data = $request->validate(['restock' => ['required', 'integer', 'min:0', 'max:99']]);
        $returns->receive($order, $return, (int) $data['restock'], $request->user()?->id);

        return to_route('admin.orders.show', $order)->with('notice', 'İade teslim alındı.');
    }

    public function reject(Request $request, Order $order, OrderReturn $return, ManageReturns $returns): RedirectResponse
    {
        Gate::authorize('fulfil-orders');
        $returns->reject($order, $return, $request->user()?->id);

        return to_route('admin.orders.show', $order)->with('notice', 'İade talebi reddedildi.');
    }

    public function refund(Request $request, Order $order, OrderReturn $return, ManageReturns $returns): RedirectResponse
    {
        Gate::authorize('collect-orders');
        $data = $request->validate([
            'refund_amount' => ['required', 'string', 'regex:/^\d{1,14}(?:[,.]\d{1,2})?$/D'],
            'refund_reference' => ['required', 'string', 'max:100'],
            'refund_confirmed' => ['accepted'],
        ]);
        $returns->refund($order, $return, Money::fromDecimal($data['refund_amount']), $data['refund_reference'], $request->user()?->id);

        return to_route('admin.orders.show', $order)->with('notice', 'İade ödemesi kaydedildi.');
    }
}
