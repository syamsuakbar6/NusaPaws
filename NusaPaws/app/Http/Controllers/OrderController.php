<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderCheckoutService;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        protected OrderCheckoutService $checkoutService,
        protected MidtransService $midtransService,
    ) {
        //
    }

    /**
     * Display the authenticated customer's product orders.
     */
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with(['items', 'payment'])
            ->latest()
            ->get();

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    /**
     * Checkout the current session cart and create a new order.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipping_address' => ['required', 'string', 'max:500'],
            ...PaymentService::methodValidationRules(true),
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var array<int, int> $cart */
        $cart = $request->session()->get('cart', []);

        $order = $this->checkoutService->checkout(
            user: $request->user(),
            cartItems: $cart,
            shippingAddress: $validated['shipping_address'],
            paymentMethod: $validated['payment_method'],
            paymentChannel: $validated['payment_channel'] ?? null,
            notes: $validated['notes'] ?? null,
        );

        $request->session()->forget('cart');

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Pesanan {$order->order_code} berhasil dibuat dan stok produk telah diperbarui. Silakan unggah bukti pembayaran.");
    }

    /**
     * Display a specific order belonging to the authenticated customer.
     */
    public function show(Request $request, Order $order): View
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $order->load(['items.product', 'items.review', 'payment']);

        if (
            $request->filled('order_id')
            && $order->payment !== null
            && $order->payment->gateway_provider === 'midtrans'
            && $order->payment->payment_code === $request->query('order_id')
        ) {
            $this->midtransService->syncStatus($order->payment);
            $order->refresh()->load(['items.product', 'items.review', 'payment']);
        }

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    /**
     * Confirm receipt of a shipped order and record exact timestamp (WIB).
     */
    public function confirmReceipt(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! $order->canConfirmReceipt()) {
            return back()->with('error', 'Pesanan ini belum berstatus dikirim atau sudah dikonfirmasi diterima.');
        }

        $receivedAt = now();

        $order->update([
            'status' => OrderStatus::Received,
            'received_at' => $receivedAt,
        ]);

        $formatted = $receivedAt->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s');

        return back()->with('success', "Penerimaan barang dikonfirmasi pada {$formatted} WIB. Terima kasih telah berbelanja di NusaPaws!");
    }

    /**
     * Cancel a pending order and restore product stocks.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->checkoutService->cancelAndRestock($order);

        return back()->with('status', "Pesanan {$order->order_code} dibatalkan dan stok produk telah dikembalikan.");
    }
}
