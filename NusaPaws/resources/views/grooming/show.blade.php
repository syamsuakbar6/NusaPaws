@extends('layouts.app')

@section('title', "Booking {$booking->booking_code} - NusaPaws")

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('grooming.bookings.index') }}" class="text-xs font-semibold text-amber-700 hover:text-amber-800">&larr; Kembali ke Booking</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Booking {{ $booking->booking_code }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($booking->canPrintReceipt())
                <a href="{{ route('receipts.grooming', $booking) }}" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition">
                    🖨️ Cetak Struk
                </a>
            @endif
            <span class="rounded-full px-3.5 py-1 text-sm font-semibold {{ $booking->status->badgeClasses() }}">
                {{ $booking->status->label() }}
            </span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-3">
            <h2 class="text-lg font-semibold text-slate-900">Detail Layanan Grooming</h2>
            <dl class="space-y-2 text-sm">
                <div>
                    <dt class="text-slate-500">Layanan</dt>
                    <dd class="font-semibold text-slate-900">{{ $booking->service_name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Hewan Peliharaan</dt>
                    <dd class="font-medium text-slate-900">{{ $booking->pet?->name }} ({{ $booking->pet?->species }})</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Outlet</dt>
                    <dd class="font-medium text-slate-900">{{ $booking->outlet?->name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Jadwal</dt>
                    <dd class="font-medium text-slate-900">{{ $booking->scheduled_date->translatedFormat('d F Y') }}, pukul {{ \Illuminate\Support\Str::substr($booking->scheduled_time, 0, 5) }} WIB</dd>
                </div>
                @if ($booking->completed_at)
                    <div>
                        <dt class="text-slate-500">Selesai Pada</dt>
                        <dd class="font-medium text-emerald-700">{{ $booking->completed_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</dd>
                    </div>
                @endif
                @if ($booking->notes)
                    <div>
                        <dt class="text-slate-500">Catatan</dt>
                        <dd class="text-slate-700">{{ $booking->notes }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div>
            @if ($booking->payment)
                <x-payment-panel :payment="$booking->payment" />
            @endif
        </div>
    </div>

    @if ($booking->status === \App\Enums\GroomingStatus::Completed)
        <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm">
            <x-review-form
                :action="route('reviews.grooming.store', $booking)"
                :title="'Rating & Ulasan Layanan '.$booking->service_name"
                :existingReview="$booking->review"
            />
        </div>
    @endif
</div>
@endsection
