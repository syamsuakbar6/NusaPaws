@extends('layouts.app')

@section('title', ($service->exists ? 'Edit Layanan Grooming' : 'Tambah Layanan Grooming').' - Admin NusaPaws')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <a href="{{ route('admin.grooming-services.index') }}" class="text-xs font-semibold text-amber-700">&larr; Kembali ke Kelola Layanan</a>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $service->exists ? 'Edit Layanan Grooming & Harga' : 'Tambah Layanan Grooming Baru' }}</h1>
    </div>

    <form
        method="POST"
        action="{{ $service->exists ? route('admin.grooming-services.update', $service) : route('admin.grooming-services.store') }}"
        enctype="multipart/form-data"
        class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-4"
    >
        @csrf
        @if ($service->exists)
            @method('PUT')
        @endif

        <div>
            <label for="outlet_id" class="mb-1 block text-sm font-medium text-slate-700">Outlet *</label>
            <select id="outlet_id" name="outlet_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                @foreach ($outlets as $outlet)
                    <option value="{{ $outlet->id }}" @selected(old('outlet_id', $service->outlet_id) == $outlet->id)>{{ $outlet->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Nama Layanan *</label>
            <input id="name" name="name" type="text" value="{{ old('name', $service->name) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="price" class="mb-1 block text-sm font-medium text-slate-700">Harga (Rp) *</label>
                <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $service->price) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="duration_minutes" class="mb-1 block text-sm font-medium text-slate-700">Durasi (Menit) *</label>
                <input id="duration_minutes" name="duration_minutes" type="number" min="15" value="{{ old('duration_minutes', $service->duration_minutes) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
            <textarea id="description" name="description" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('description', $service->description) }}</textarea>
        </div>

        <div>
            <label for="image" class="mb-1 block text-sm font-medium text-slate-700">Foto Layanan Grooming (Opsional)</label>
            <input id="image" name="image" type="file" accept="image/*" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active)) class="rounded border-slate-300 text-amber-600">
            <span>Aktifkan layanan grooming ini</span>
        </label>

        <div class="pt-2">
            <button type="submit" class="rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 cursor-pointer">
                {{ $service->exists ? 'Simpan Perubahan' : 'Tambah Layanan' }}
            </button>
        </div>
    </form>
</div>
@endsection
