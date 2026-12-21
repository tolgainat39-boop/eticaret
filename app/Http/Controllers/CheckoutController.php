<?php

namespace App\Http\Controllers;

use App\Domain\Cart\Cart;
use App\Domain\Cart\ManageCart;
use App\Domain\Orders\CashOnDelivery;
use App\Domain\Orders\Order;
use App\Domain\Store\StoreSettings;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function create(Request $request, ManageCart $carts, CashOnDelivery $payment): Response|RedirectResponse
    {
        $store = StoreSettings::current();
        $user = $this->customer($request);
        try {
            $quote = $carts->withCart($user, $request->session(), false, fn (?Cart $cart) => $payment->quote($cart, $store));
        } catch (ValidationException $error) {
            return to_route('cart.show')->withErrors($error->errors());
        }

        $key = (string) Str::uuid();
        $pending = $request->session()->get('checkout_quotes', []);
        $pending[$key] = [
            'fingerprint' => CashOnDelivery::fingerprint($quote),
            'expires' => now()->addMinutes(20)->timestamp,
            'user_id' => $user?->id,
        ];
        $request->session()->put('checkout_quotes', array_slice($pending, -5, null, true));

        return response()->view('orders.checkout', ['store' => $store, 'quote' => $quote, 'key' => $key])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, ManageCart $carts, CashOnDelivery $payment): RedirectResponse
    {
        $validated = $request->validate([
            'checkout_key' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9][0-9 ()-]{5,30}$/D'],
            'city' => ['required', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:800'],
            'billing_address' => ['nullable', 'string', 'max:800'],
            'accepted_terms' => ['accepted'],
        ]);
        $key = $validated['checkout_key'];
        $pending = $request->session()->get('checkout_quotes.'.$key);
        $user = $this->customer($request);
        if (! is_array($pending) || $pending['expires'] < now()->timestamp || ($pending['user_id'] ?? null) !== $user?->id) {
            return to_route('checkout.create')->withErrors(['checkout' => 'Sipariş özetini yeniden açıp kontrol edin.']);
        }

        try {
            $order = $carts->withCart($user, $request->session(), false, fn (?Cart $cart) => $payment->place(
                $cart, $user, $key, $pending['fingerprint'], Arr::except($validated, ['checkout_key', 'accepted_terms']),
            ));
        } catch (ValidationException $error) {
            return to_route('checkout.create')->withErrors($error->errors())->withInput(Arr::except($validated, ['checkout_key', 'accepted_terms']));
        }

        if ($user === null) {
            $receipts = $request->session()->get('order_receipts', []);
            $receipts[$order->id] = $receipts[$order->id] ?? now()->addDay()->timestamp;
            $request->session()->put('order_receipts', array_slice($receipts, -10, null, true));
        }

        return to_route('checkout.receipt', $order);
    }

    public function history(Request $request): Response
    {
        $user = $this->customer($request);
        abort_unless($user !== null, 403);

        return response()->view('orders.history', [
            'orders' => Order::query()->where('user_id', $user->id)->latest('id')->paginate(15),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function receipt(Request $request, Order $order): Response
    {
        $user = $this->customer($request);
        abort_unless($order->user_id !== null
            ? $order->user_id === $user?->id
            : $request->session()->get('order_receipts.'.$order->id, 0) >= now()->timestamp, 404);

        return response()->view('orders.receipt', ['order' => $order->load('items')])->header('Cache-Control', 'private, no-store');
    }

    private function customer(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }
}
