@extends('layouts.app')

@section('title', 'Lupa Password - NusaPaws')

@section('content')
<div class="mx-auto max-w-md py-8">
    <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Lupa Password</h1>
        <p class="mt-1 text-sm text-slate-600">
            Masukkan email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang password.
        </p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Email Terdaftar <span class="text-rose-600">*</span>
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="nama@email.com"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 transition cursor-pointer">
                Kirim Link Reset Password
            </button>
        </form>

        <div class="mt-5 flex items-center justify-between text-sm">
            <a href="{{ route('password.forgot-email') }}" class="font-medium text-amber-700 hover:text-amber-800">Lupa email juga?</a>
            <a href="{{ route('login') }}" class="text-slate-600 hover:text-slate-900">Kembali ke Masuk</a>
        </div>
    </div>
</div>
@endsection
