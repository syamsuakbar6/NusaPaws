@extends('layouts.app')

@section('title', 'Daftar Akun - NusaPaws')

@section('content')
<div class="mx-auto max-w-md py-6">
    <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-900">Buat Akun NusaPaws</h1>
            <p class="mt-1 text-sm text-slate-600">Nomor HP digunakan juga untuk pemulihan jika lupa email.</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Nama Lengkap <span class="text-rose-600">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    placeholder="Nama lengkap Anda"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('name')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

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
                    placeholder="nama@email.com"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Nomor HP / WhatsApp <span class="text-rose-600">*</span>
                </label>
                <input
                    id="phone"
                    name="phone"
                    type="text"
                    value="{{ old('phone') }}"
                    required
                    placeholder="08xxxxxxxxxx"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('phone')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="address" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Alamat Pengiriman (Opsional)
                </label>
                <textarea
                    id="address"
                    name="address"
                    rows="2"
                    placeholder="Alamat lengkap untuk pengiriman produk"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >{{ old('address') }}</textarea>
                @error('address')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <x-password-input
                name="password"
                label="Password"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                hint="Gunakan minimal 8 karakter. Klik ikon mata untuk mengecek ketikan."
                :required="true"
            />

            <x-password-input
                name="password_confirmation"
                label="Konfirmasi Password"
                autocomplete="new-password"
                placeholder="Ulangi password"
                :required="true"
            />

            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 transition cursor-pointer">
                Daftar Akun
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-amber-700 hover:text-amber-800">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
