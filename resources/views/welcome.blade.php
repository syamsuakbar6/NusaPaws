@extends('layouts.app')

@section('title', 'NusaPaws - Pet Shop & Grooming Terpercaya')

@section('content')
<div class="space-y-10 py-6">
    <section class="rounded-3xl border border-amber-100 bg-gradient-to-br from-amber-50 via-white to-orange-50 p-8 sm:p-12 text-center shadow-sm">
        <span class="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3.5 py-1 text-xs font-semibold text-amber-800">
            🐾 NusaPaws Pet Shop &amp; Grooming
        </span>
        <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">
            Perawatan &amp; Kebutuhan Terbaik untuk Anabul Kesayangan
        </h1>
        <p class="mx-auto mt-4 max-w-2xl text-base text-slate-600">
            Belanja kebutuhan hewan dengan stok real-time, pesan layanan grooming profesional, unggah bukti pembayaran dengan mudah, dan pantau pengiriman hingga konfirmasi terima.
        </p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('catalog.products') }}" class="rounded-xl bg-amber-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 transition">
                Belanja Produk
            </a>
            <a href="{{ route('catalog.grooming') }}" class="rounded-xl border border-amber-200 bg-white px-6 py-3 text-sm font-semibold text-amber-800 hover:bg-amber-50 transition">
                Pesan Grooming
            </a>
            @auth
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition">
                        Buka Panel Admin
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Masuk Akun
                </a>
            @endauth
        </div>
    </section>
</div>
@endsection
