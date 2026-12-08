@extends('layouts.app')

@section('title', 'Panel Admin - NusaPaws')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-bold text-slate-900">Panel Admin NusaPaws</h1>
        <p class="mt-1 text-sm text-slate-600">
            Selamat datang, {{ auth()->user()->name }}. Panel ini terlindungi oleh middleware role admin.
        </p>
    </div>
</div>
@endsection
