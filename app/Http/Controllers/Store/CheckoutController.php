<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CheckoutRequest;
use App\Models\Cart;
use App\Models\Order;
use App\Services\Cart\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private CheckoutService $checkoutService
    ) {}

    /**
     * Display the checkout page.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->getCurrentCart($request);

        $cart->load([
            'items.product',
            'items.variant',
        ]);

        if ($cart->items->isEmpty()) {
            return redirect()
                ->route('store.cart.index')
                ->with('error', 'Your cart is empty.');
        }

        return view('store.checkout', compact('cart'));
    }

    /**
     * Create an order from the current cart.
     */
    public function store(
        CheckoutRequest $request
    ): RedirectResponse {
        $cart = $this->getCurrentCart($request);

        $order = $this->checkoutService->placeOrder(
            $cart,
            $request->validated(),
            Auth::user(),
            Auth::check()
                ? null
                : $request->session()->getId()
        );

        // Keep guest order confirmation within the current session.
        $request->session()->put(
            'checkout_completed_order_number',
            $order->order_number
        );

        return redirect()
            ->route('store.checkout.complete', [
                'orderNumber' => $order->order_number,
            ]);
    }

    /**
     * Display order placement confirmation.
     */
    public function complete(
        Request $request,
        string $orderNumber
    ): View {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if (Auth::check()) {
            abort_unless(
                (int) $order->user_id === (int) Auth::id(),
                403
            );
        } else {
            abort_unless(
                $request->session()->get(
                    'checkout_completed_order_number'
                ) === $order->order_number
                    && $order->user_id === null,
                403
            );
        }

        $order->load('items');

        return view('store.checkout-success', compact('order'));
    }

    /**
     * Retrieve the current customer's active cart.
     */
    private function getCurrentCart(Request $request): Cart
    {
        return $this->cartService->getOrCreateActiveCart(
            Auth::id(),
            Auth::check()
                ? null
                : $request->session()->getId(),
            'BDT'
        );
    }
}
