@extends('layouts.app')

@section('title', 'Masuk - NusaPaws')

@section('content')
<div class="mx-auto max-w-md py-8">
    <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 text-center">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-2xl">🐾</span>
            <h1 class="mt-3 text-2xl font-bold text-slate-900">Masuk ke NusaPaws</h1>
            <p class="mt-1 text-sm text-slate-600">Kelola pesanan produk, jadwal grooming, dan akun Anda.</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Email <span class="text-rose-600">*</span>
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="nama@email.com"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <x-password-input
                name="password"
                label="Password"
                autocomplete="current-password"
                placeholder="Masukkan password Anda"
                :required="true"
            />

            <div class="flex items-center justify-between text-xs sm:text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                    <span>Ingat saya</span>
                </label>

                <div class="flex items-center gap-3">
                    <a href="{{ route('password.forgot-email') }}" class="font-medium text-amber-700 hover:text-amber-800">
                        Lupa email?
                    </a>
                    <span class="text-slate-300">|</span>
                    <a href="{{ route('password.request') }}" class="font-medium text-amber-700 hover:text-amber-800">
                        Lupa password?
                    </a>
                </div>
            </div>

            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500/40 transition cursor-pointer">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-amber-700 hover:text-amber-800">Daftar sekarang</a>
        </p>
    </div>
</div>
@endsection
