@extends('layouts.app')

@section('title', "Pesanan {$order->order_code} - NusaPaws")

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-amber-700 hover:text-amber-800">&larr; Kembali ke Pesanan</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Pesanan {{ $order->order_code }}</h1>
            <p class="text-sm text-slate-500">Dibuat: {{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($order->canPrintReceipt())
                <a href="{{ route('receipts.order', $order) }}" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition">
                    🖨️ Cetak Struk
                </a>
            @endif
            <span class="rounded-full px-3.5 py-1 text-sm font-semibold {{ $order->status->badgeClasses() }}">
                {{ $order->status->label() }}
            </span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-4">
                <h2 class="text-lg font-semibold text-slate-900">Status Pengiriman &amp; Penerimaan</h2>
                <dl class="space-y-2 text-sm">
                    <div>
                        <dt class="text-slate-500">Alamat Pengiriman</dt>
                        <dd class="font-medium text-slate-900">{{ $order->shipping_address }}</dd>
                    </div>
                    @if ($order->tracking_number)
                        <div>
                            <dt class="text-slate-500">Nomor Resi</dt>
                            <dd class="font-mono font-semibold text-slate-900">{{ $order->tracking_number }}</dd>
                        </div>
                    @endif
                    @if ($order->shipped_at)
                        <div>
                            <dt class="text-slate-500">Dikirim Pada</dt>
                            <dd class="font-medium text-slate-900">{{ $order->shipped_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') }} WIB</dd>
                        </div>
                    @endif
                    @if ($order->received_at)
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">
                            <dt class="text-xs font-semibold uppercase tracking-wide">Sudah Diterima</dt>
                            <dd class="mt-0.5 font-bold">{{ $order->received_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') }} WIB</dd>
                        </div>
                    @endif
                </dl>

                @if ($order->canConfirmReceipt())
                    <form method="POST" action="{{ route('orders.confirm-receipt', $order) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                            Konfirmasi Barang Diterima
                        </button>
                    </form>
                @endif

                @if (in_array($order->status, [\App\Enums\OrderStatus::PendingPayment, \App\Enums\OrderStatus::AwaitingVerification], true))
                    <form method="POST" action="{{ route('orders.cancel', $order) }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-rose-200 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 transition cursor-pointer">
                            Batalkan Pesanan (Kembalikan Stok)
                        </button>
                    </form>
                @endif
            </div>

            <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-3">
                <h2 class="text-lg font-semibold text-slate-900">Rincian Produk</h2>
                @foreach ($order->items as $item)
                    <div class="border-b border-slate-100 pb-3 last:border-0 space-y-2">
                        <div class="flex items-center justify-between text-sm">
                            <div>
                                <p class="font-medium text-slate-900">{{ $item->product_name }}</p>
                                <p class="text-xs text-slate-500">{{ $item->quantity }} &times; Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</p>
                            </div>
                            <span class="font-semibold text-slate-900">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                        </div>

                        @if ($order->status === \App\Enums\OrderStatus::Received)
                            <x-review-form
                                :action="route('reviews.order-item.store', $item)"
                                :title="'Ulasan untuk '.$item->product_name"
                                :existingReview="$item->review"
                            />
                        @endif
                    </div>
                @endforeach
                <div class="flex justify-between pt-2 text-sm text-slate-600">
                    <span>Ongkos Kirim</span>
                    <span>Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-base font-bold text-amber-700">
                    <span>Total Bayar</span>
                    <span>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div>
            @if ($order->payment)
                <x-payment-panel :payment="$order->payment" />
            @endif
        </div>
    </div>
</div>
@endsection
