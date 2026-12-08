<div class="flex flex-wrap items-center gap-2 border-b border-amber-100 pb-4">
    <a href="{{ route('admin.dashboard') }}" class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
        Ringkasan
    </a>
    <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-semibold {{ request()->routeIs('admin.payments.*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
        <span>Verifikasi Pembayaran</span>
        @if (($adminPendingPaymentsCount ?? 0) > 0)
            <span class="rounded-full bg-rose-600 px-2 py-0.5 text-xs font-bold text-white">{{ $adminPendingPaymentsCount }}</span>
        @endif
    </a>
    <a href="{{ route('admin.products.index') }}" class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ request()->routeIs('admin.products.*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
        Kelola Produk
    </a>
    <a href="{{ route('admin.grooming-services.index') }}" class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ request()->routeIs('admin.grooming-services.*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
        Kelola Layanan Grooming
    </a>
    <a href="{{ route('admin.orders.index') }}" class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ request()->routeIs('admin.orders.*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
        Pesanan &amp; Pengiriman
    </a>
    <a href="{{ route('admin.grooming-bookings.index') }}" class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ request()->routeIs('admin.grooming-bookings.*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
        Booking Grooming
    </a>
</div>
