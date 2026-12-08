<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderCheckoutService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(protected OrderCheckoutService $checkoutService)
    {
        //
    }

    /**
     * Display all customer product orders with receipt confirmation status.
     */
    public function index(): View
    {
        $orders = Order::query()
            ->with(['user', 'items', 'payment'])
            ->latest()
            ->get();

        return view('admin.orders.index', [
            'orders' => $orders,
        ]);
    }

    /**
     * Display detailed order information for admin verification & shipping.
     */
    public function show(Order $order): View
    {
        $order->load(['user', 'items.product', 'payment.verifier']);

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    /**
     * Mark a paid processing order as shipped.
     */
    public function ship(Request $request, Order $order): RedirectResponse
    {
        if ($order->status !== OrderStatus::Processing) {
            return back()->with('error', 'Pesanan hanya bisa dikirim setelah pembayaran terverifikasi (Diproses).');
        }

        $validated = $request->validate([
            'tracking_number' => ['nullable', 'string', 'max:100'],
        ]);

        $order->update([
            'status' => OrderStatus::Shipped,
            'tracking_number' => $validated['tracking_number'] ?? null,
            'shipped_at' => now(),
        ]);

        return back()->with('success', "Pesanan {$order->order_code} berstatus Sedang Dikirim.");
    }

    /**
     * Cancel an order from admin panel and restore product stocks.
     */
    public function cancel(Order $order): RedirectResponse
    {
        $this->checkoutService->cancelAndRestock($order);

        return back()->with('status', "Pesanan {$order->order_code} dibatalkan dan stok dikembalikan.");
    }
}
