@extends('layouts.app')

@section('title', 'Pesanan Saya - NusaPaws')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-slate-900">Daftar Pesanan Produk Saya</h1>

    @forelse ($orders as $order)
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="font-mono font-bold text-slate-900">{{ $order->order_code }}</span>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status->badgeClasses() }}">
                        {{ $order->status->label() }}
                    </span>
                </div>
                <p class="text-sm text-slate-600">
                    {{ $order->items->count() }} item &bull; Total: <strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>
                </p>
                @if ($order->received_at)
                    <p class="text-xs font-medium text-emerald-700">
                        Diterima pada: {{ $order->received_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') }} WIB
                    </p>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @if ($order->canPrintReceipt())
                    <a href="{{ route('receipts.order', $order) }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition">
                        Cetak Struk
                    </a>
                @endif
                <a href="{{ route('orders.show', $order) }}" class="rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 transition">
                    Detail &amp; Pembayaran
                </a>
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
            Anda belum memiliki pesanan produk.
        </div>
    @endforelse
</div>
@endsection
