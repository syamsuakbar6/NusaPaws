<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Display the customer's shopping cart and checkout form.
     */
    public function index(Request $request): View
    {
        $cart = $this->getCart($request);
        $products = Product::query()
            ->whereIn('id', array_keys($cart))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $items = [];
        $subtotal = 0.0;

        foreach ($cart as $productId => $quantity) {
            $product = $products->get($productId);
            if ($product === null) {
                continue;
            }

            $lineTotal = (float) $product->price * $quantity;
            $subtotal += $lineTotal;

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => $lineTotal,
            ];
        }

        return view('cart.index', [
            'items' => $items,
            'subtotal' => $subtotal,
            'shippingCost' => $items === [] ? 0.0 : 15000.0,
            'user' => $request->user(),
        ]);
    }

    /**
     * Add a product to the session cart.
     */
    public function add(Request $request, Product $product): RedirectResponse
    {
        if (! $product->is_active || $product->stock < 1) {
            return back()->with('error', "Stok {$product->name} sedang habis atau tidak tersedia.");
        }

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.$product->stock],
        ]);

        $quantityToAdd = (int) ($validated['quantity'] ?? 1);
        $cart = $this->getCart($request);
        $newQuantity = ($cart[$product->id] ?? 0) + $quantityToAdd;

        if ($newQuantity > $product->stock) {
            return back()->with('error', "Jumlah di keranjang melebihi stok {$product->name} ({$product->stock}).");
        }

        $cart[$product->id] = $newQuantity;
        $request->session()->put('cart', $cart);

        return back()->with('success', "{$product->name} ditambahkan ke keranjang.");
    }

    /**
     * Update the quantity of a product in the session cart.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.max(1, $product->stock)],
        ]);

        $cart = $this->getCart($request);

        if (! isset($cart[$product->id])) {
            return back();
        }

        $cart[$product->id] = (int) $validated['quantity'];
        $request->session()->put('cart', $cart);

        return back()->with('success', 'Jumlah keranjang diperbarui.');
    }

    /**
     * Remove a product from the session cart.
     */
    public function remove(Request $request, Product $product): RedirectResponse
    {
        $cart = $this->getCart($request);
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        return back()->with('status', "{$product->name} dihapus dari keranjang.");
    }

    /**
     * Retrieve the normalized cart array from the session.
     *
     * @return array<int, int>
     */
    protected function getCart(Request $request): array
    {
        /** @var array<int|string, mixed> $raw */
        $raw = $request->session()->get('cart', []);
        $cart = [];

        foreach ($raw as $productId => $qty) {
            $count = (int) $qty;
            if ($count > 0) {
                $cart[(int) $productId] = $count;
            }
        }

        return $cart;
    }
}
