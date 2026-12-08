@extends('layouts.app')

@section('title', 'Lupa / Pulihkan Email - NusaPaws')

@section('content')
<div class="mx-auto max-w-md py-8">
    <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Lupa Email Akun?</h1>
        <p class="mt-1 text-sm text-slate-600">
            Verifikasi identitas dengan <strong>Nomor HP terdaftar</strong> dan <strong>Password</strong> Anda untuk melihat email lama atau langsung menggantinya ke email baru.
        </p>

        @if (session('recovered_email'))
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-medium">Email yang terdaftar pada akun Anda:</p>
                <p class="mt-1 font-mono text-base font-bold">{{ session('recovered_email') }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('password.forgot-email.store') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Nomor HP Terdaftar <span class="text-rose-600">*</span>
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

            <x-password-input
                name="password"
                label="Password Akun"
                autocomplete="current-password"
                placeholder="Masukkan password akun Anda"
                :required="true"
            />

            <div>
                <label for="new_email" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Langsung Ganti ke Email Baru (Opsional)
                </label>
                <input
                    id="new_email"
                    name="new_email"
                    type="email"
                    value="{{ old('new_email') }}"
                    placeholder="Kosongkan jika hanya ingin melihat email lama"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('new_email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 transition cursor-pointer">
                Verifikasi &amp; Pulihkan Email
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            <a href="{{ route('login') }}" class="font-medium text-amber-700 hover:text-amber-800">Kembali ke halaman Masuk</a>
        </p>
    </div>
</div>
@endsection
