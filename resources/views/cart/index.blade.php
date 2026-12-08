@extends('layouts.app')

@section('title', 'Keranjang Belanja - NusaPaws')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-slate-900">Keranjang &amp; Checkout</h1>

    @if ($items === [])
        <div class="rounded-2xl border border-amber-100 bg-white p-8 text-center space-y-3">
            <p class="text-sm text-slate-600">Keranjang belanja Anda masih kosong.</p>
            <a href="{{ route('catalog.products') }}" class="inline-block rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700">
                Lihat Katalog Produk
            </a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-3">
                @foreach ($items as $item)
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-100 bg-white p-4 shadow-sm">
                        <div>
                            <h2 class="font-bold text-slate-900">{{ $item['product']->name }}</h2>
                            <p class="text-sm text-slate-600">Rp {{ number_format((float) $item['product']->price, 0, ',', '.') }} &times; {{ $item['quantity'] }}</p>
                            <p class="text-xs text-slate-500">Stok tersedia: {{ $item['product']->stock }}</p>
                        </div>

                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('cart.update', $item['product']) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ $item['product']->stock }}" class="w-20 rounded-xl border border-slate-300 px-2.5 py-1.5 text-sm">
                                <button type="submit" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50 cursor-pointer">
                                    Ubah
                                </button>
                            </form>

                            <form method="POST" action="{{ route('cart.remove', $item['product']) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm h-fit space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Ringkasan Pesanan</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-600">Subtotal Produk</dt>
                        <dd class="font-medium">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-600">Biaya Pengiriman</dt>
                        <dd class="font-medium">Rp {{ number_format($shippingCost, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold text-amber-700">
                        <dt>Total Bayar</dt>
                        <dd>Rp {{ number_format($subtotal + $shippingCost, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('orders.store') }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <div>
                        <label for="shipping_address" class="mb-1 block text-xs font-medium text-slate-700">Alamat Pengiriman *</label>
                        <textarea id="shipping_address" name="shipping_address" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('shipping_address', $user->address) }}</textarea>
                        @error('shipping_address')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="payment_method" class="mb-1 block text-xs font-medium text-slate-700">Metode Pembayaran *</label>
                        <select id="payment_method" name="payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="transfer_bank">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="ewallet">E-Wallet</option>
                        </select>
                    </div>

                    <div>
                        <label for="payment_channel" class="mb-1 block text-xs font-medium text-slate-700">Bank / Channel (Opsional)</label>
                        <input id="payment_channel" name="payment_channel" type="text" placeholder="BCA / Mandiri / QRIS" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label for="notes" class="mb-1 block text-xs font-medium text-slate-700">Catatan</label>
                        <input id="notes" name="notes" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                        Buat Pesanan Sekarang
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
