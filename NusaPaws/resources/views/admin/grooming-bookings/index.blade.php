@extends('layouts.app')

@section('title', 'Kelola Booking Grooming - Admin NusaPaws')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-slate-900">Manajemen Booking Grooming</h1>

    @include('admin.partials.nav')

    <div class="space-y-4">
        @forelse ($bookings as $booking)
            <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span class="font-mono font-bold text-slate-900">{{ $booking->booking_code }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $booking->status->badgeClasses() }}">{{ $booking->status->label() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $booking->user?->name }} &bull; {{ $booking->service_name }} &bull; Hewan: {{ $booking->pet?->name }}
                        </p>
                        <p class="text-xs text-slate-500">
                            Jadwal: {{ $booking->scheduled_date->translatedFormat('d F Y') }}, {{ \Illuminate\Support\Str::substr($booking->scheduled_time, 0, 5) }} WIB &bull; Total: Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.grooming-bookings.status', $booking) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-medium">
                            @foreach (\App\Enums\GroomingStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($booking->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                            Ubah Status
                        </button>
                    </form>
                </div>

                @if ($booking->payment)
                    <div class="border-t border-slate-100 pt-3">
                        @include('admin.partials.payment-verification-actions', ['payment' => $booking->payment])
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada booking grooming.
            </div>
        @endforelse
    </div>
</div>
@endsection
