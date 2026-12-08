@extends('layouts.app')

@section('title', "Struk {$transactionCode} - NusaPaws")

@section('content')
<div class="mx-auto max-w-xl space-y-5">
    <div class="flex items-center justify-between gap-3 print:hidden">
        <a href="{{ $backUrl }}" class="text-sm font-semibold text-amber-700 hover:text-amber-800">&larr; Kembali</a>

        <button
            type="button"
            onclick="window.print()"
            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition cursor-pointer"
        >
            <span>🖨️ Cetak Struk</span>
        </button>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm print:border-0 print:shadow-none print:p-0">
        <div class="border-b border-dashed border-slate-300 pb-4 text-center">
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900">🐾 NusaPaws Pet Shop &amp; Grooming</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ $typeLabel }}</p>
            <p class="mt-2 font-mono text-sm font-bold text-slate-800">{{ $transactionCode }}</p>
        </div>

        <dl class="mt-4 space-y-1.5 border-b border-dashed border-slate-300 pb-4 text-xs sm:text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Tanggal Bayar / Terbit</dt>
                <dd class="font-medium text-slate-900">{{ $issuedAt->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') }} WIB</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Pelanggan</dt>
                <dd class="font-medium text-slate-900">{{ $customer?->name }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Status</dt>
                <dd class="font-semibold text-emerald-700">{{ $statusLabel }}</dd>
            </div>
            @if ($payment)
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Kode Pembayaran</dt>
                    <dd class="font-mono text-slate-900">{{ $payment->payment_code }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Metode Pembayaran</dt>
                    <dd class="font-medium text-slate-900">{{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }} {{ $payment->payment_channel ? "({$payment->payment_channel})" : '' }}</dd>
                </div>
            @endif
            @foreach ($meta as $label => $value)
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="text-right font-medium text-slate-900">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-4 border-b border-dashed border-slate-300 pb-4 space-y-2.5 text-sm">
            @foreach ($lineItems as $item)
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="font-medium text-slate-900">{{ $item['name'] }}</p>
                        <p class="text-xs text-slate-500">{{ $item['quantity'] }} &times; Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</p>
                    </div>
                    <span class="font-semibold text-slate-900">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>

        <dl class="mt-4 space-y-1.5 text-sm">
            <div class="flex justify-between">
                <dt class="text-slate-600">Subtotal</dt>
                <dd class="font-medium text-slate-900">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
            </div>
            @if ($shippingCost > 0)
                <div class="flex justify-between">
                    <dt class="text-slate-600">Biaya Pengiriman</dt>
                    <dd class="font-medium text-slate-900">Rp {{ number_format($shippingCost, 0, ',', '.') }}</dd>
                </div>
            @endif
            <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900">
                <dt>Total Dibayar</dt>
                <dd>Rp {{ number_format($totalAmount, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <p class="mt-6 text-center text-xs text-slate-500">
            Terima kasih telah mempercayakan kebutuhan anabul Anda kepada NusaPaws!
        </p>
    </div>
</div>
@endsection
