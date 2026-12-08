@extends('layouts.app')

@section('title', 'Katalog Produk - NusaPaws')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Katalog Produk NusaPaws</h1>
            <p class="text-sm text-slate-600">Stok produk diperbarui otomatis saat transaksi dibuat.</p>
        </div>

        <form method="GET" action="{{ route('catalog.products') }}" class="flex flex-wrap items-center gap-2">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari produk..."
                class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-amber-500 focus:outline-none"
            >
            <select name="category" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                Filter
            </button>
        </form>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($products as $product)
            <div class="flex flex-col justify-between rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
                <div>
                    @if ($product->image_path)
                        <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="mb-4 h-44 w-full rounded-xl object-cover">
                    @else
                        <div class="mb-4 flex h-36 items-center justify-center rounded-xl bg-amber-50 text-4xl">🛍️</div>
                    @endif

                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-medium text-amber-800">{{ $product->category }}</span>
                        <span class="font-semibold {{ $product->stock > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                            Stok: {{ $product->stock }}
                        </span>
                    </div>

                    <h2 class="mt-2.5 text-lg font-bold text-slate-900">{{ $product->name }}</h2>
                    <p class="mt-1 text-sm text-slate-600 line-clamp-2">{{ $product->description }}</p>
                </div>

                <div class="mt-4 border-t border-slate-100 pt-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-lg font-bold text-amber-700">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
                        @if ($product->reviews_count > 0)
                            <span class="text-xs font-medium text-slate-600">
                                ⭐ {{ number_format((float) $product->reviews_avg_rating, 1) }} ({{ $product->reviews_count }})
                            </span>
                        @endif
                    </div>

                    @auth
                        @if ($product->stock > 0)
                            <form method="POST" action="{{ route('cart.add', $product) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}" class="w-20 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                <button type="submit" class="flex-1 rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                                    + Keranjang
                                </button>
                            </form>
                        @else
                            <button type="button" disabled class="w-full rounded-xl bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-500">
                                Stok Habis
                            </button>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="block w-full rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-center text-sm font-semibold text-amber-800 hover:bg-amber-100 transition">
                            Masuk untuk Membeli
                        </a>
                    @endauth
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada produk yang sesuai filter Anda.
            </div>
        @endforelse
    </div>
</div>
@endsection
