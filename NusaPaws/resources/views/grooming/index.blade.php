@extends('layouts.app')

@section('title', 'Booking Grooming Saya - NusaPaws')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-slate-900">Jadwal Booking Grooming Saya</h1>
        <a href="{{ route('catalog.grooming') }}" class="rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
            + Pesan Grooming
        </a>
    </div>

    @forelse ($bookings as $booking)
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="font-mono font-bold text-slate-900">{{ $booking->booking_code }}</span>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $booking->status->badgeClasses() }}">
                        {{ $booking->status->label() }}
                    </span>
                </div>
                <p class="text-sm text-slate-700">
                    {{ $booking->service_name }} &bull; Hewan: <strong>{{ $booking->pet?->name }}</strong> &bull; Outlet: {{ $booking->outlet?->name }}
                </p>
                <p class="text-xs text-slate-500">
                    Jadwal: {{ $booking->scheduled_date->translatedFormat('d F Y') }}, pukul {{ \Illuminate\Support\Str::substr($booking->scheduled_time, 0, 5) }} WIB &bull; Total: Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if ($booking->canPrintReceipt())
                    <a href="{{ route('receipts.grooming', $booking) }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Cetak Struk
                    </a>
                @endif
                <a href="{{ route('grooming.bookings.show', $booking) }}" class="rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                    Detail &amp; Pembayaran
                </a>
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
            Belum ada booking grooming.
        </div>
    @endforelse
</div>
@endsection
