<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GroomingStatus;
use App\Http\Controllers\Controller;
use App\Models\GroomingBooking;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroomingBookingController extends Controller
{
    /**
     * Display all grooming bookings for admin management.
     */
    public function index(): View
    {
        $bookings = GroomingBooking::query()
            ->with(['user', 'pet', 'outlet', 'service', 'payment'])
            ->latest()
            ->get();

        return view('admin.grooming-bookings.index', [
            'bookings' => $bookings,
        ]);
    }

    /**
     * Update the operational status of a grooming booking.
     */
    public function updateStatus(Request $request, GroomingBooking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(GroomingStatus::class)],
        ]);

        $newStatus = GroomingStatus::from($validated['status']);

        $booking->update([
            'status' => $newStatus,
            'completed_at' => $newStatus === GroomingStatus::Completed ? ($booking->completed_at ?? now()) : $booking->completed_at,
        ]);

        return back()->with('success', "Status booking {$booking->booking_code} diperbarui menjadi {$newStatus->label()}.");
    }
}
