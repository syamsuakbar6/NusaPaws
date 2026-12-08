@extends('layouts.app')

@section('title', 'Pesanan & Pengiriman - Admin NusaPaws')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-slate-900">Manajemen Pesanan &amp; Penerimaan Barang</h1>

    @include('admin.partials.nav')

    <div class="overflow-x-auto rounded-2xl border border-amber-100 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-amber-50/70 text-left text-xs font-semibold uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Pelanggan</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status Pesanan</th>
                    <th class="px-4 py-3">Konfirmasi Penerimaan User</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $order->order_code }}</td>
                        <td class="px-4 py-3">{{ $order->user?->name }}</td>
                        <td class="px-4 py-3 font-semibold text-amber-700">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status->badgeClasses() }}">
                                {{ $order->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($order->received_at)
                                <span class="font-semibold text-emerald-700">Sudah Diterima</span>
                                <p class="text-xs text-slate-600">
                                    {{ $order->received_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') }} WIB
                                </p>
                            @else
                                <span class="text-xs font-medium text-slate-500">Belum Diterima</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                Kelola
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada pesanan masuk.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
