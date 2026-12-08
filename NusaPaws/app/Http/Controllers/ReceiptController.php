<?php

namespace App\Http\Controllers;

use App\Models\GroomingBooking;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReceiptController extends Controller
{
    /**
     * Display a printable receipt for a paid product order.
     */
    public function order(Request $request, Order $order): View
    {
        $user = $request->user();

        if ($user === null || ($order->user_id !== $user->id && ! $user->isAdmin())) {
            abort(403);
        }

        if (! $order->canPrintReceipt()) {
            abort(403, 'Struk hanya tersedia setelah pembayaran terverifikasi lunas.');
        }

        $order->load(['user', 'items', 'payment']);

        $lineItems = $order->items->map(fn ($item): array => [
            'name' => $item->product_name,
            'quantity' => $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'subtotal' => (float) $item->subtotal,
        ])->all();

        return view('receipts.show', [
            'typeLabel' => 'Struk Pembelian Produk',
            'transactionCode' => $order->order_code,
            'customer' => $order->user,
            'payment' => $order->payment,
            'statusLabel' => $order->status->label(),
            'issuedAt' => $order->paid_at ?? $order->created_at,
            'lineItems' => $lineItems,
            'subtotal' => (float) $order->subtotal,
            'shippingCost' => (float) $order->shipping_cost,
            'totalAmount' => (float) $order->total_amount,
            'meta' => [
                'Alamat Pengiriman' => $order->shipping_address,
                'Nomor Resi' => $order->tracking_number ?: '-',
            ],
            'backUrl' => $user->isAdmin() ? route('admin.orders.show', $order) : route('orders.show', $order),
        ]);
    }

    /**
     * Display a printable receipt for a paid grooming booking.
     */
    public function grooming(Request $request, GroomingBooking $booking): View
    {
        $user = $request->user();

        if ($user === null || ($booking->user_id !== $user->id && ! $user->isAdmin())) {
            abort(403);
        }

        if (! $booking->canPrintReceipt()) {
            abort(403, 'Struk hanya tersedia setelah pembayaran terverifikasi lunas.');
        }

        $booking->load(['user', 'pet', 'outlet', 'payment']);

        return view('receipts.show', [
            'typeLabel' => 'Struk Layanan Grooming',
            'transactionCode' => $booking->booking_code,
            'customer' => $booking->user,
            'payment' => $booking->payment,
            'statusLabel' => $booking->status->label(),
            'issuedAt' => $booking->paid_at ?? $booking->created_at,
            'lineItems' => [
                [
                    'name' => $booking->service_name.' (Hewan: '.$booking->pet?->name.')',
                    'quantity' => 1,
                    'unit_price' => (float) $booking->total_amount,
                    'subtotal' => (float) $booking->total_amount,
                ],
            ],
            'subtotal' => (float) $booking->total_amount,
            'shippingCost' => 0.0,
            'totalAmount' => (float) $booking->total_amount,
            'meta' => [
                'Outlet' => $booking->outlet?->name ?? '-',
                'Jadwal Grooming' => $booking->scheduled_date->translatedFormat('d F Y').', '.Str::substr($booking->scheduled_time, 0, 5).' WIB',
            ],
            'backUrl' => $user->isAdmin() ? route('admin.grooming-bookings.index') : route('grooming.bookings.show', $booking),
        ]);
    }
}
