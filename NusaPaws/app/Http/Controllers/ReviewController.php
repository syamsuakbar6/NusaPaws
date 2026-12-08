<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\GroomingBooking;
use App\Models\GroomingService;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Store a star rating and comment for a received product order item.
     */
    public function storeOrderItem(Request $request, OrderItem $orderItem): RedirectResponse
    {
        $orderItem->loadMissing(['order', 'review']);

        if ($orderItem->order->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($orderItem->order->status !== OrderStatus::Received) {
            return back()->with('error', 'Ulasan hanya dapat dikirim setelah barang dikonfirmasi diterima.');
        }

        if ($orderItem->review !== null) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk item ini.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::query()->create([
            'user_id' => $request->user()->id,
            'reviewable_type' => Product::class,
            'reviewable_id' => $orderItem->product_id,
            'source_type' => OrderItem::class,
            'source_id' => $orderItem->id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return back()->with('success', 'Terima kasih! Rating dan ulasan produk berhasil dikirim.');
    }

    /**
     * Store a star rating and comment for a completed grooming booking.
     */
    public function storeGroomingBooking(Request $request, GroomingBooking $booking): RedirectResponse
    {
        $booking->loadMissing('review');

        if ($booking->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! $booking->canBeReviewed()) {
            return back()->with('error', 'Ulasan hanya dapat diberikan satu kali setelah layanan grooming selesai.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::query()->create([
            'user_id' => $request->user()->id,
            'reviewable_type' => GroomingService::class,
            'reviewable_id' => $booking->grooming_service_id,
            'source_type' => GroomingBooking::class,
            'source_id' => $booking->id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return back()->with('success', 'Terima kasih! Rating dan ulasan grooming berhasil dikirim.');
    }
}
