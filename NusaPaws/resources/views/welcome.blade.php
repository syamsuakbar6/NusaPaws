@extends('layouts.app')

@section('title', 'NusaPaws - Pet Shop & Grooming Terpercaya')

@section('content')
<div class="space-y-12 py-4">
    {{-- Hero Section --}}
    <section class="grid items-center gap-8 rounded-3xl border border-amber-100 bg-gradient-to-br from-amber-50 via-white to-orange-50 p-6 sm:p-10 lg:grid-cols-2 shadow-sm">
        <div class="space-y-4 text-center lg:text-left">
            <span class="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3.5 py-1 text-xs font-semibold text-amber-800">
                🐾 NusaPaws Pet Shop &amp; Grooming
            </span>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">
                Lindungi &amp; Rawat Anabul Nusantara
            </h1>
            <p class="text-base text-slate-600 leading-relaxed">
                Belanja kebutuhan pakan, vitamin, dan mainan dengan stok otomatis, pesan jadwal grooming di outlet pilihan, unggah bukti pembayaran, dan cetak struk langsung.
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3 pt-2 lg:justify-start">
                <a href="{{ route('catalog.products') }}" class="rounded-xl bg-amber-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 transition">
                    Belanja Produk
                </a>
                <a href="{{ route('catalog.grooming') }}" class="rounded-xl border border-amber-200 bg-white px-6 py-3 text-sm font-semibold text-amber-800 hover:bg-amber-50 transition">
                    Booking Grooming
                </a>
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition">
                            Panel Admin
                        </a>
                    @endif
                @endauth
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-amber-100 bg-white shadow-sm">
            <img
                src="{{ asset('images/hero/hero-dog.jpg') }}"
                alt="Anabul kesayangan NusaPaws"
                class="h-64 w-full object-cover object-center sm:h-80"
            >
        </div>
    </section>

    {{-- Layanan Grooming Populer --}}
    @if ($featuredServices->isNotEmpty())
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-2xl font-bold text-slate-900">Layanan Grooming Populer</h2>
                <a href="{{ route('catalog.grooming') }}" class="text-sm font-semibold text-amber-700 hover:text-amber-800">Lihat semua &rarr;</a>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featuredServices as $service)
                    <div class="overflow-hidden rounded-2xl border border-amber-100 bg-white shadow-sm flex flex-col justify-between">
                        <div>
                            @if ($service->imageUrl())
                                <img src="{{ $service->imageUrl() }}" alt="{{ $service->name }}" class="h-44 w-full object-cover">
                            @endif
                            <div class="p-5">
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">{{ $service->outlet?->name }}</span>
                                <h3 class="mt-2 text-lg font-bold text-slate-900">{{ $service->name }}</h3>
                                <p class="mt-1 text-sm text-slate-600">{{ $service->description }}</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-100 px-5 py-3.5 text-sm">
                            <span class="font-bold text-amber-700">Rp {{ number_format((float) $service->price, 0, ',', '.') }}</span>
                            <a href="{{ route('catalog.grooming') }}" class="font-semibold text-slate-800 hover:text-amber-700">Pesan &rarr;</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Produk Pilihan --}}
    @if ($featuredProducts->isNotEmpty())
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-2xl font-bold text-slate-900">Produk Pilihan</h2>
                <a href="{{ route('catalog.products') }}" class="text-sm font-semibold text-amber-700 hover:text-amber-800">Belanja semua &rarr;</a>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featuredProducts as $product)
                    <div class="overflow-hidden rounded-2xl border border-amber-100 bg-white shadow-sm flex flex-col justify-between">
                        <div>
                            @if ($product->imageUrl())
                                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="h-40 w-full object-cover">
                            @endif
                            <div class="p-4">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-medium text-amber-800">{{ $product->category }}</span>
                                    <span class="font-semibold text-emerald-700">Stok {{ $product->stock }}</span>
                                </div>
                                <h3 class="mt-2 font-bold text-slate-900">{{ $product->name }}</h3>
                            </div>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-100 px-4 py-3 text-sm">
                            <span class="font-bold text-amber-700">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
                            <a href="{{ route('catalog.products') }}" class="text-xs font-semibold text-slate-800 hover:text-amber-700">Lihat &rarr;</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Outlet Kami --}}
    @if ($outlets->isNotEmpty())
        <section class="space-y-4">
            <h2 class="text-2xl font-bold text-slate-900">Outlet NusaPaws</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($outlets as $outlet)
                    <div class="overflow-hidden rounded-2xl border border-amber-100 bg-white shadow-sm">
                        @if ($outlet->imageUrl())
                            <img src="{{ $outlet->imageUrl() }}" alt="{{ $outlet->name }}" class="h-40 w-full object-cover">
                        @endif
                        <div class="p-5 space-y-1 text-sm">
                            <h3 class="text-lg font-bold text-slate-900">{{ $outlet->name }}</h3>
                            <p class="text-slate-600">{{ $outlet->address }}</p>
                            <p class="text-xs text-slate-500">{{ $outlet->operating_hours }} &bull; {{ $outlet->phone }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
