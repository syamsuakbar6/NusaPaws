@extends('layouts.app')

@section('title', 'Panel Admin - NusaPaws')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Panel Admin NusaPaws</h1>
        <p class="mt-1 text-sm text-slate-600">Kelola produk, layanan grooming, verifikasi bukti bayar, dan pantau penerimaan barang pelanggan.</p>
    </div>

    @include('admin.partials.nav')

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Menunggu Verifikasi Pembayaran</p>
            <p class="mt-1 text-3xl font-bold text-sky-700">{{ $stats['pending_payments_count'] }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Pesanan Siap Dikirim</p>
            <p class="mt-1 text-3xl font-bold text-indigo-700">{{ $stats['orders_to_ship_count'] }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Pesanan Sudah Diterima User</p>
            <p class="mt-1 text-3xl font-bold text-emerald-700">{{ $stats['orders_received_count'] }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Produk Aktif</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ $stats['products_count'] }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Layanan Grooming Aktif</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ $stats['services_count'] }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Grooming Terjadwal / Berjalan</p>
            <p class="mt-1 text-3xl font-bold text-amber-700">{{ $stats['active_grooming_count'] }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Pesanan Terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-amber-700">Lihat semua</a>
            </div>
            @forelse ($recentOrders as $order)
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-sm last:border-0">
                    <div>
                        <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-semibold text-slate-900 hover:text-amber-700">{{ $order->order_code }}</a>
                        <p class="text-xs text-slate-500">{{ $order->user?->name }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada pesanan.</p>
            @endforelse
        </div>

        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Booking Grooming Terbaru</h2>
                <a href="{{ route('admin.grooming-bookings.index') }}" class="text-xs font-semibold text-amber-700">Lihat semua</a>
            </div>
            @forelse ($recentBookings as $booking)
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-sm last:border-0">
                    <div>
                        <p class="font-mono font-semibold text-slate-900">{{ $booking->booking_code }}</p>
                        <p class="text-xs text-slate-500">{{ $booking->user?->name }} &bull; {{ $booking->pet?->name }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $booking->status->badgeClasses() }}">{{ $booking->status->label() }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada booking grooming.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
