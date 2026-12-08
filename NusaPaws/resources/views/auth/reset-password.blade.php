@extends('layouts.app')

@section('title', 'Reset Password - NusaPaws')

@section('content')
<div class="mx-auto max-w-md py-8">
    <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Buat Password Baru</h1>
        <p class="mt-1 text-sm text-slate-600">Masukkan password baru untuk akun Anda.</p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Email <span class="text-rose-600">*</span>
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $email) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <x-password-input
                name="password"
                label="Password Baru"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                :required="true"
            />

            <x-password-input
                name="password_confirmation"
                label="Konfirmasi Password Baru"
                autocomplete="new-password"
                placeholder="Ulangi password baru"
                :required="true"
            />

            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 transition cursor-pointer">
                Simpan Password Baru
            </button>
        </form>
    </div>
</div>
@endsection
