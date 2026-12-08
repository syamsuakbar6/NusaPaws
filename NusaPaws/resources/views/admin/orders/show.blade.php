@extends('layouts.app')

@section('title', "Kelola {$order->order_code} - Admin NusaPaws")

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-amber-700">&larr; Kembali ke Pesanan</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Detail Pesanan {{ $order->order_code }}</h1>
            <p class="text-sm text-slate-600">Pelanggan: {{ $order->user?->name }} ({{ $order->user?->email }})</p>
        </div>

        <span class="rounded-full px-3.5 py-1 text-sm font-semibold {{ $order->status->badgeClasses() }}">
            {{ $order->status->label() }}
        </span>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-4">
                <h2 class="text-lg font-semibold text-slate-900">Status Penerimaan &amp; Pengiriman</h2>

                @if ($order->received_at)
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">
                        <p class="text-xs font-bold uppercase tracking-wide">Sudah Diterima oleh Pelanggan</p>
                        <p class="mt-1 text-sm font-semibold">
                            Tanggal &amp; Jam: {{ $order->received_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') }} WIB
                        </p>
                    </div>
                @else
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-900 text-sm">
                        Pelanggan <strong>belum mengonfirmasi</strong> penerimaan barang.
                    </div>
                @endif

                <dl class="space-y-2 text-sm">
                    <div>
                        <dt class="text-slate-500">Alamat Pengiriman</dt>
                        <dd class="font-medium text-slate-900">{{ $order->shipping_address }}</dd>
                    </div>
                    @if ($order->tracking_number)
                        <div>
                            <dt class="text-slate-500">Nomor Resi</dt>
                            <dd class="font-mono font-semibold">{{ $order->tracking_number }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($order->status === \App\Enums\OrderStatus::Processing)
                    <form method="POST" action="{{ route('admin.orders.ship', $order) }}" class="space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        <div>
                            <label for="tracking_number" class="mb-1 block text-xs font-medium text-slate-700">Nomor Resi Pengiriman (Opsional)</label>
                            <input id="tracking_number" name="tracking_number" type="text" placeholder="Contoh: JNE-123456789" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <button type="submit" class="rounded-xl bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700 cursor-pointer">
                            Tandai Sedang Dikirim
                        </button>
                    </form>
                @endif

                @if (! in_array($order->status, [\App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::Received, \App\Enums\OrderStatus::Cancelled], true))
                    <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="pt-2">
                        @csrf
                        <button type="submit" class="rounded-xl border border-rose-200 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                            Batalkan Pesanan &amp; Kembalikan Stok
                        </button>
                    </form>
                @endif
            </div>

            <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-2">
                <h2 class="text-lg font-semibold text-slate-900">Item Pesanan</h2>
                @foreach ($order->items as $item)
                    <div class="flex justify-between text-sm border-b border-slate-100 pb-2 last:border-0">
                        <span>{{ $item->product_name }} &times; {{ $item->quantity }}</span>
                        <span class="font-semibold">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
                <div class="flex justify-between pt-2 font-bold text-amber-700">
                    <span>Total</span>
                    <span>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        @if ($order->payment)
            <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-4 h-fit">
                <h2 class="text-lg font-semibold text-slate-900">Verifikasi Pembayaran</h2>
                @include('admin.partials.payment-verification-actions', ['payment' => $order->payment])
            </div>
        @endif
    </div>
</div>
@endsection
