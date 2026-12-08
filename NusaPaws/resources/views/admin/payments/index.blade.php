@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran - Admin NusaPaws')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Verifikasi Pembayaran Masuk</h1>
            <p class="text-sm text-slate-600">Periksa foto bukti transfer/QRIS dari pesanan produk maupun booking grooming.</p>
        </div>

        <form method="GET" action="{{ route('admin.payments.index') }}" class="flex items-center gap-2">
            <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                @foreach (\App\Enums\PaymentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                Filter
            </button>
        </form>
    </div>

    @include('admin.partials.nav')

    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($payments as $payment)
            <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        @if ($payment->payable instanceof \App\Models\Order)
                            <span class="rounded-md bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-800">Pesanan Produk</span>
                            <a href="{{ route('admin.orders.show', $payment->payable) }}" class="ml-1.5 font-mono text-sm font-bold text-slate-900 hover:text-amber-700">
                                {{ $payment->payable->order_code }}
                            </a>
                        @elseif ($payment->payable instanceof \App\Models\GroomingBooking)
                            <span class="rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Booking Grooming</span>
                            <a href="{{ route('admin.grooming-bookings.index') }}" class="ml-1.5 font-mono text-sm font-bold text-slate-900 hover:text-amber-700">
                                {{ $payment->payable->booking_code }}
                            </a>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">
                            Pelanggan: <strong>{{ $payment->user?->name }}</strong>
                            @if ($payment->paid_at)
                                &bull; Diunggah {{ $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
                            @endif
                        </p>
                    </div>
                </div>

                @include('admin.partials.payment-verification-actions', ['payment' => $payment])
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Tidak ada data pembayaran untuk filter ini.
            </div>
        @endforelse
    </div>
</div>
@endsection
