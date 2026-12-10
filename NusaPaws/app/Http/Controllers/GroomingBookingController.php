<?php

namespace App\Http\Controllers;

use App\Enums\GroomingStatus;
use App\Enums\PaymentStatus;
use App\Models\GroomingBooking;
use App\Models\GroomingService;
use App\Models\Payment;
use App\Models\Pet;
use App\Notifications\NewAdminActivityNotification;
use App\Services\MidtransService;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GroomingBookingController extends Controller
{
    public function __construct(protected MidtransService $midtransService)
    {
        //
    }

    /**
     * Display the authenticated customer's grooming bookings.
     */
    public function index(Request $request): View
    {
        $bookings = $request->user()
            ->groomingBookings()
            ->with(['pet', 'outlet', 'service', 'payment', 'review'])
            ->latest()
            ->get();

        return view('grooming.index', [
            'bookings' => $bookings,
        ]);
    }

    /**
     * Create a new grooming booking and payment record.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pet_id' => ['required', 'integer', 'exists:pets,id'],
            'grooming_service_id' => ['required', 'integer', 'exists:grooming_services,id'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
            ...PaymentService::methodValidationRules(true),
        ]);

        $user = $request->user();
        $pet = Pet::query()->whereKey($validated['pet_id'])->firstOrFail();

        if ($pet->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'pet_id' => 'Hewan peliharaan yang dipilih bukan milik akun Anda.',
            ]);
        }

        $service = GroomingService::query()
            ->whereKey($validated['grooming_service_id'])
            ->where('is_active', true)
            ->first();

        if ($service === null) {
            throw ValidationException::withMessages([
                'grooming_service_id' => 'Layanan grooming sedang tidak aktif.',
            ]);
        }

        $booking = DB::transaction(function () use ($user, $pet, $service, $validated): GroomingBooking {
            do {
                $bookingCode = 'NP-GRM-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
            } while (GroomingBooking::query()->where('booking_code', $bookingCode)->exists());

            $booking = GroomingBooking::query()->create([
                'booking_code' => $bookingCode,
                'user_id' => $user->id,
                'pet_id' => $pet->id,
                'outlet_id' => $service->outlet_id,
                'grooming_service_id' => $service->id,
                'service_name' => $service->name,
                'total_amount' => $service->price,
                'scheduled_date' => $validated['scheduled_date'],
                'scheduled_time' => $validated['scheduled_time'].':00',
                'notes' => $validated['notes'] ?? null,
                'status' => GroomingStatus::PendingPayment,
            ]);

            $resolvedChannel = PaymentService::resolveChannel(
                $validated['payment_method'],
                $validated['payment_channel'] ?? null
            );

            Payment::query()->create([
                'payable_type' => GroomingBooking::class,
                'payable_id' => $booking->id,
                'user_id' => $user->id,
                'payment_code' => 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'payment_method' => $validated['payment_method'],
                'payment_channel' => $resolvedChannel,
                'amount' => $service->price,
                'status' => PaymentStatus::Pending,
            ]);

            return $booking;
        });

        NewAdminActivityNotification::notifyAdmins(
            title: 'Booking Grooming Baru',
            message: "{$user->name} memesan {$service->name} ({$booking->booking_code})",
            code: $booking->booking_code,
            activityType: 'grooming',
            url: route('admin.grooming-bookings.index'),
            amount: (float) $booking->total_amount,
        );

        return redirect()
            ->route('grooming.bookings.show', $booking)
            ->with('success', "Booking grooming {$booking->booking_code} berhasil dibuat. Silakan unggah bukti pembayaran.");
    }

    /**
     * Display a specific grooming booking belonging to the authenticated customer.
     */
    public function show(Request $request, GroomingBooking $booking): View
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403);
        }

        $booking->load(['pet', 'outlet', 'service', 'payment', 'review']);

        if (
            $request->filled('order_id')
            && $booking->payment !== null
            && $booking->payment->gateway_provider === 'midtrans'
            && $booking->payment->payment_code === $request->query('order_id')
        ) {
            $this->midtransService->syncStatus($booking->payment);
            $booking->refresh()->load(['pet', 'outlet', 'service', 'payment', 'review']);
        }

        return view('grooming.show', [
            'booking' => $booking,
        ]);
    }
}
