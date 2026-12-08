@extends('layouts.app')

@section('title', ($product->exists ? 'Edit Produk' : 'Tambah Produk').' - Admin NusaPaws')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-amber-700">&larr; Kembali ke Kelola Produk</a>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $product->exists ? 'Edit Produk & Harga' : 'Tambah Produk Baru' }}</h1>
    </div>

    <form
        method="POST"
        action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        enctype="multipart/form-data"
        class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-4"
    >
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Nama Produk *</label>
            <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="category" class="mb-1 block text-sm font-medium text-slate-700">Kategori *</label>
                <input id="category" name="category" type="text" value="{{ old('category', $product->category ?: 'Makanan Kucing') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="price" class="mb-1 block text-sm font-medium text-slate-700">Harga (Rp) *</label>
                <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $product->price) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="stock" class="mb-1 block text-sm font-medium text-slate-700">Stok *</label>
                <input id="stock" name="stock" type="number" min="0" value="{{ old('stock', $product->stock) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
            <textarea id="description" name="description" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('description', $product->description) }}</textarea>
        </div>

        <div>
            <label for="image" class="mb-1 block text-sm font-medium text-slate-700">Foto Produk (Opsional)</label>
            <input id="image" name="image" type="file" accept="image/*" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="rounded border-slate-300 text-amber-600">
            <span>Tampilkan produk di katalog</span>
        </label>

        <div class="pt-2">
            <button type="submit" class="rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 cursor-pointer">
                {{ $product->exists ? 'Simpan Perubahan' : 'Tambah Produk' }}
            </button>
        </div>
    </form>
</div>
@endsection
