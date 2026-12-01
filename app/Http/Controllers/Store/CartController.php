<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private CartService $cartService
    ) {}

    /**
     * Display the current customer's cart.
     */
    public function index(Request $request): View
    {
        $cart = $this->getCurrentCart($request);

        $cart->load([
            'items.product',
            'items.variant',
        ]);

        if ($cart->items->isEmpty()) {
            return view('store.empty-cart', compact('cart'));
        }

        return view('store.cart', compact('cart'));
    }

    /**
     * Add a product or variant to the cart.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],
            'product_variant_id' => [
                'nullable',
                'integer',
                'exists:product_variants,id',
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $cart = $this->getCurrentCart($request);

        $this->cartService->addItem(
            $cart,
            (int) $validated['product_id'],
            (int) $validated['quantity'],
            isset($validated['product_variant_id'])
                ? (int) $validated['product_variant_id']
                : null
        );

        return redirect()
            ->route('store.cart.index')
            ->with('success', 'Product added to your cart.');
    }

    /**
     * Update the quantity of a cart item.
     */
    public function update(
        Request $request,
        int $cart
    ): RedirectResponse {
        $validated = $request->validate([
            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $currentCart = $this->getCurrentCart($request);

        $this->cartService->updateItemQuantity(
            $currentCart,
            $cart,
            (int) $validated['quantity']
        );

        return redirect()
            ->route('store.cart.index')
            ->with('success', 'Cart quantity updated.');
    }

    /**
     * Remove an item from the cart.
     */
    public function destroy(
        Request $request,
        int $cart
    ): RedirectResponse {
        $currentCart = $this->getCurrentCart($request);

        $this->cartService->removeItem(
            $currentCart,
            $cart
        );

        return redirect()
            ->route('store.cart.index')
            ->with('success', 'Product removed from your cart.');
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
