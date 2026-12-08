@extends('layouts.app')

@section('title', 'Hewan Peliharaan Saya - NusaPaws')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm h-fit">
        <h1 class="text-lg font-bold text-slate-900">Tambah Hewan Peliharaan</h1>
        <form method="POST" action="{{ route('pets.store') }}" class="mt-4 space-y-3.5">
            @csrf
            <div>
                <label for="name" class="mb-1 block text-xs font-medium text-slate-700">Nama Hewan *</label>
                <input id="name" name="name" type="text" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="species" class="mb-1 block text-xs font-medium text-slate-700">Jenis Hewan *</label>
                <input id="species" name="species" type="text" required placeholder="Kucing / Anjing" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="breed" class="mb-1 block text-xs font-medium text-slate-700">Ras</label>
                <input id="breed" name="breed" type="text" placeholder="Persia / Poodle" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="age_months" class="mb-1 block text-xs font-medium text-slate-700">Usia (Bulan)</label>
                <input id="age_months" name="age_months" type="number" min="1" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="notes" class="mb-1 block text-xs font-medium text-slate-700">Catatan</label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 cursor-pointer">
                Simpan Hewan
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-4">
        <h2 class="text-xl font-bold text-slate-900">Daftar Hewan Saya</h2>
        @forelse ($pets as $pet)
            <div class="flex items-center justify-between rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
                <div>
                    <h3 class="font-bold text-slate-900">{{ $pet->name }}</h3>
                    <p class="text-sm text-slate-600">{{ $pet->species }} {{ $pet->breed ? "• {$pet->breed}" : '' }} {{ $pet->age_months ? "• {$pet->age_months} bulan" : '' }}</p>
                    @if ($pet->notes)
                        <p class="mt-1 text-xs text-slate-500">{{ $pet->notes }}</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('pets.destroy', $pet) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                        Hapus
                    </button>
                </form>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">
                Belum ada data hewan peliharaan.
            </div>
        @endforelse
    </div>
</div>
@endsection
