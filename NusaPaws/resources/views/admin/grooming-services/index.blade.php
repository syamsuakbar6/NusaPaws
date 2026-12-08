@extends('layouts.app')

@section('title', 'Kelola Layanan Grooming - Admin NusaPaws')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-slate-900">Kelola Layanan Grooming</h1>
        <a href="{{ route('admin.grooming-services.create') }}" class="rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
            + Tambah Layanan Grooming
        </a>
    </div>

    @include('admin.partials.nav')

    <div class="overflow-x-auto rounded-2xl border border-amber-100 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-amber-50/70 text-left text-xs font-semibold uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3">Layanan</th>
                    <th class="px-4 py-3">Outlet</th>
                    <th class="px-4 py-3">Harga</th>
                    <th class="px-4 py-3">Durasi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($services as $service)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $service->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $service->outlet?->name }}</td>
                        <td class="px-4 py-3 font-semibold text-amber-700">Rp {{ number_format((float) $service->price, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $service->duration_minutes }} menit</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $service->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('admin.grooming-services.edit', $service) }}" class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-semibold hover:bg-slate-50">Edit / Harga</a>
                            <form method="POST" action="{{ route('admin.grooming-services.destroy', $service) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada layanan grooming.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
