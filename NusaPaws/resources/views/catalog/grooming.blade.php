@extends('layouts.app')

@section('title', 'Layanan Grooming - NusaPaws')

@section('content')
<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Layanan Grooming NusaPaws</h1>
        <p class="text-sm text-slate-600">Pilih paket perawatan terbaik dan jadwalkan grooming untuk anabul Anda.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 grid gap-4 sm:grid-cols-2">
            @forelse ($services as $service)
                <div class="overflow-hidden rounded-2xl border border-amber-100 bg-white shadow-sm flex flex-col justify-between">
                    <div>
                        @if ($service->imageUrl())
                            <img src="{{ $service->imageUrl() }}" alt="{{ $service->name }}" class="h-44 w-full object-cover">
                        @else
                            <div class="flex h-36 items-center justify-center bg-amber-50 text-4xl">🛁</div>
                        @endif
                        <div class="p-5">
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">
                                {{ $service->outlet?->name }}
                            </span>
                            <h2 class="mt-2.5 text-lg font-bold text-slate-900">{{ $service->name }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ $service->description }}</p>
                        </div>
                    </div>
                    <div class="border-t border-slate-100 px-5 py-3.5 flex items-center justify-between text-sm">
                        <span class="font-bold text-amber-700">Rp {{ number_format((float) $service->price, 0, ',', '.') }}</span>
                        <div class="flex items-center gap-2 text-xs text-slate-500">
                            @if ($service->reviews_count > 0)
                                <span class="font-medium text-slate-700">⭐ {{ number_format((float) $service->reviews_avg_rating, 1) }} ({{ $service->reviews_count }})</span>
                            @endif
                            <span>{{ $service->duration_minutes }} menit</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">
                    Belum ada layanan grooming aktif.
                </div>
            @endforelse
        </div>

        <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm h-fit">
            <h2 class="text-lg font-bold text-slate-900">Buat Jadwal Grooming</h2>

            @auth
                @if ($pets->isEmpty())
                    <p class="mt-3 text-sm text-slate-600">
                        Anda belum memiliki data hewan peliharaan. Tambahkan terlebih dahulu sebelum memesan grooming.
                    </p>
                    <a href="{{ route('pets.index') }}" class="mt-4 inline-block rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                        Tambah Data Hewan
                    </a>
                @else
                    <form method="POST" action="{{ route('grooming.bookings.store') }}" class="mt-4 space-y-3.5">
                        @csrf

                        <div>
                            <label for="pet_id" class="mb-1 block text-xs font-medium text-slate-700">Pilih Hewan</label>
                            <select id="pet_id" name="pet_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($pets as $pet)
                                    <option value="{{ $pet->id }}">{{ $pet->name }} ({{ $pet->species }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="grooming_service_id" class="mb-1 block text-xs font-medium text-slate-700">Pilih Layanan</label>
                            <select id="grooming_service_id" name="grooming_service_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($services as $service)
                                    <option value="{{ $service->id }}">{{ $service->name }} - Rp {{ number_format((float) $service->price, 0, ',', '.') }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="scheduled_date" class="mb-1 block text-xs font-medium text-slate-700">Tanggal</label>
                                <input id="scheduled_date" name="scheduled_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('scheduled_date', now()->addDay()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="scheduled_time" class="mb-1 block text-xs font-medium text-slate-700">Jam</label>
                                <input id="scheduled_time" name="scheduled_time" type="time" value="{{ old('scheduled_time', '10:00') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>

                        <x-payment-method-selector />

                        <div>
                            <label for="notes" class="mb-1 block text-xs font-medium text-slate-700">Catatan Tambahan</label>
                            <textarea id="notes" name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="Kondisi khusus anabul..."></textarea>
                        </div>

                        <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                            Pesan Grooming
                        </button>
                    </form>
                @endif
            @else
                <p class="mt-3 text-sm text-slate-600">Silakan masuk terlebih dahulu untuk memesan jadwal grooming.</p>
                <a href="{{ route('login') }}" class="mt-4 inline-block rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white">Masuk</a>
            @endauth
        </div>
    </div>
</div>
@endsection
