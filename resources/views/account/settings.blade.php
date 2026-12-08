@extends('layouts.app')

@section('title', 'Pengaturan Akun & Keamanan - NusaPaws')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pengaturan Akun &amp; Keamanan</h1>
            <p class="text-sm text-slate-600">Perbarui profil, ganti email (termasuk opsi jika lupa email lama), dan ubah password.</p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                Keluar dari Akun
            </button>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Profil Dasar --}}
        <section class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Informasi Profil</h2>
            <p class="mt-0.5 text-xs text-slate-500">Email aktif saat ini: <span class="font-mono font-semibold text-slate-800">{{ $user->email }}</span></p>

            <form method="POST" action="{{ route('account.profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="profile_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                    <input
                        id="profile_name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                    >
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor HP / WhatsApp</label>
                    <input
                        id="profile_phone"
                        name="phone"
                        type="text"
                        value="{{ old('phone', $user->phone) }}"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                    >
                    @error('phone')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat Pengiriman</label>
                    <textarea
                        id="profile_address"
                        name="address"
                        rows="3"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                    >{{ old('address', $user->address) }}</textarea>
                    @error('address')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                    Simpan Profil
                </button>
            </form>
        </section>

        {{-- Ganti Password --}}
        <section class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Ganti Password</h2>
            <p class="mt-0.5 text-xs text-slate-500">Gunakan ikon mata untuk memastikan password baru yang diketik sudah benar.</p>

            <form method="POST" action="{{ route('account.password.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <x-password-input
                    id="password_change_current"
                    name="current_password"
                    label="Password Saat Ini"
                    autocomplete="current-password"
                    placeholder="Masukkan password saat ini"
                    :required="true"
                />

                <x-password-input
                    id="password_change_new"
                    name="password"
                    label="Password Baru"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    :required="true"
                />

                <x-password-input
                    id="password_change_confirmation"
                    name="password_confirmation"
                    label="Konfirmasi Password Baru"
                    autocomplete="new-password"
                    placeholder="Ulangi password baru"
                    :required="true"
                />

                <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                    Perbarui Password
                </button>
            </form>
        </section>
    </div>

    {{-- Ganti Email Baru --}}
    <section class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Ganti Email Baru</h2>
        <p class="mt-0.5 text-xs text-slate-500">
            Masukkan email lama dan password Anda. Jika lupa nama email lama, centang opsi verifikasi dengan Nomor HP terdaftar.
        </p>

        <form method="POST" action="{{ route('account.email.update') }}" class="mt-4 grid gap-4 md:grid-cols-2">
            @csrf
            @method('PUT')

            <div class="md:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                    <input
                        id="forgot_old_email_toggle"
                        type="checkbox"
                        name="forgot_old_email"
                        value="1"
                        @checked(old('forgot_old_email'))
                        class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                    >
                    <span>Saya lupa email lama, verifikasi dengan Nomor HP terdaftar</span>
                </label>
            </div>

            <div id="old_email_field" class="{{ old('forgot_old_email') ? 'hidden' : '' }}">
                <label for="old_email" class="mb-1.5 block text-sm font-medium text-slate-700">Email Lama</label>
                <input
                    id="old_email"
                    name="old_email"
                    type="email"
                    value="{{ old('old_email', $user->email) }}"
                    placeholder="email-lama@email.com"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('old_email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div id="recovery_phone_field" class="{{ old('forgot_old_email') ? '' : 'hidden' }}">
                <label for="recovery_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor HP Terdaftar</label>
                <input
                    id="recovery_phone"
                    name="phone"
                    type="text"
                    value="{{ old('phone') }}"
                    placeholder="08xxxxxxxxxx"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('phone')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="new_email" class="mb-1.5 block text-sm font-medium text-slate-700">Email Baru</label>
                <input
                    id="new_email"
                    name="new_email"
                    type="email"
                    value="{{ old('new_email') }}"
                    required
                    placeholder="email-baru@email.com"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/25"
                >
                @error('new_email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2 max-w-md">
                <x-password-input
                    id="email_change_password"
                    name="current_password"
                    label="Konfirmasi Password Akun"
                    autocomplete="current-password"
                    placeholder="Masukkan password Anda saat ini"
                    :required="true"
                />
            </div>

            <div class="md:col-span-2">
                <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                    Ganti Email Sekarang
                </button>
            </div>
        </form>
    </section>
</div>

@push('scripts')
<script>
    (function () {
        const toggle = document.getElementById('forgot_old_email_toggle');
        const oldEmailField = document.getElementById('old_email_field');
        const phoneField = document.getElementById('recovery_phone_field');

        if (!toggle || !oldEmailField || !phoneField) {
            return;
        }

        toggle.addEventListener('change', function () {
            oldEmailField.classList.toggle('hidden', toggle.checked);
            phoneField.classList.toggle('hidden', !toggle.checked);
        });
    })();
</script>
@endpush
@endsection
