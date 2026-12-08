<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NusaPaws - Pet Shop & Grooming')</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-screen bg-[#FFFDF9] text-slate-800 antialiased flex flex-col">
    @php
        $cartCount = array_sum(array_map('intval', session('cart', [])));
    @endphp

    <header class="sticky top-0 z-40 border-b border-amber-100 bg-white/95 backdrop-blur print:hidden">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-xl font-bold tracking-tight text-amber-700">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 text-lg">🐾</span>
                <span>NusaPaws</span>
            </a>

            <nav class="flex flex-wrap items-center gap-3 sm:gap-4 text-sm font-medium">
                <a href="{{ route('home') }}" class="text-slate-600 hover:text-amber-700 transition">Beranda</a>
                <a href="{{ route('catalog.products') }}" class="text-slate-600 hover:text-amber-700 transition">Produk</a>
                <a href="{{ route('catalog.grooming') }}" class="text-slate-600 hover:text-amber-700 transition">Grooming</a>

                @auth
                    <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1 text-slate-700 hover:text-amber-700 transition">
                        <span>Keranjang</span>
                        @if ($cartCount > 0)
                            <span class="rounded-full bg-amber-600 px-2 py-0.5 text-xs font-semibold text-white">{{ $cartCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('orders.index') }}" class="text-slate-600 hover:text-amber-700 transition">Pesanan</a>
                    <a href="{{ route('grooming.bookings.index') }}" class="text-slate-600 hover:text-amber-700 transition">Booking</a>
                    <a href="{{ route('pets.index') }}" class="text-slate-600 hover:text-amber-700 transition">Hewan</a>

                    @if (auth()->user()->isAdmin())
                        <div class="relative" data-admin-bell-wrapper>
                            <button
                                type="button"
                                data-admin-bell-toggle
                                aria-label="Notifikasi Admin"
                                aria-expanded="false"
                                class="relative inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition cursor-pointer"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                </svg>

                                @if (($adminUnreadNotificationsCount ?? 0) > 0)
                                    <span
                                        data-admin-bell-badge
                                        class="absolute -right-1.5 -top-1.5 inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white shadow"
                                    >
                                        {{ $adminUnreadNotificationsCount }}
                                    </span>
                                @endif
                            </button>

                            <div
                                data-admin-bell-menu
                                class="hidden absolute right-0 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-3 shadow-lg z-50"
                            >
                                <div class="mb-2 flex items-center justify-between border-b border-slate-100 pb-2">
                                    <span class="text-xs font-bold uppercase tracking-wide text-slate-600">Notifikasi Pesanan Baru</span>
                                    @if (($adminUnreadNotificationsCount ?? 0) > 0)
                                        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold text-amber-700 hover:underline cursor-pointer">
                                                Tandai semua dibaca
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <div class="max-h-72 space-y-2 overflow-y-auto">
                                    @forelse ($adminUnreadNotifications ?? [] as $notification)
                                        <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                                            @csrf
                                            <button type="submit" class="w-full rounded-xl border border-amber-100 bg-amber-50/60 p-2.5 text-left hover:bg-amber-100/70 transition cursor-pointer">
                                                <p class="text-xs font-bold text-slate-900">{{ $notification->data['title'] ?? 'Pesanan Baru' }}</p>
                                                <p class="mt-0.5 text-xs text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                                                <p class="mt-1 text-[11px] text-slate-400">
                                                    {{ $notification->created_at->timezone('Asia/Jakarta')->diffForHumans() }}
                                                </p>
                                            </button>
                                        </form>
                                    @empty
                                        <p class="py-4 text-center text-xs text-slate-500">Tidak ada notifikasi baru.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-white hover:bg-slate-800 transition">
                            <span>Panel Admin</span>
                        </a>
                    @endif

                    <a href="{{ route('account.settings') }}" class="text-slate-700 hover:text-amber-700 transition">
                        Akun
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-slate-700 hover:text-amber-700 transition">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-amber-600 px-3.5 py-1.5 text-white shadow-sm hover:bg-amber-700 transition">
                        Daftar
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
            @if (session('success'))
                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 print:hidden" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('status'))
                <div class="mb-5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800 print:hidden" role="alert">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 print:hidden" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="border-t border-amber-100 bg-white py-5 text-center text-xs text-slate-500 print:hidden">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            &copy; {{ date('Y') }} NusaPaws Pet Shop &amp; Grooming. Semua waktu menggunakan zona WIB (Asia/Jakarta).
        </div>
    </footer>

    <script>
        document.addEventListener('click', function (event) {
            const toggleButton = event.target.closest('[data-password-toggle]');
            if (toggleButton) {
                const wrapper = toggleButton.closest('[data-password-wrapper]');
                const input = wrapper ? wrapper.querySelector('input') : null;
                if (input) {
                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    toggleButton.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    toggleButton.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Lihat password');

                    const eyeOpen = toggleButton.querySelector('[data-eye-open]');
                    const eyeClosed = toggleButton.querySelector('[data-eye-closed]');
                    if (eyeOpen && eyeClosed) {
                        eyeOpen.classList.toggle('hidden', isHidden);
                        eyeClosed.classList.toggle('hidden', !isHidden);
                    }
                }
                return;
            }

            const bellToggle = event.target.closest('[data-admin-bell-toggle]');
            const bellWrapper = document.querySelector('[data-admin-bell-wrapper]');
            const bellMenu = bellWrapper ? bellWrapper.querySelector('[data-admin-bell-menu]') : null;

            if (bellToggle && bellMenu) {
                const isOpen = !bellMenu.classList.contains('hidden');
                bellMenu.classList.toggle('hidden', isOpen);
                bellToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                return;
            }

            if (bellMenu && bellWrapper && !bellWrapper.contains(event.target)) {
                bellMenu.classList.add('hidden');
            }
        });

        document.addEventListener('change', function (event) {
            const radio = event.target.closest('[data-star-rating-form] input[name="rating"]');
            if (!radio) {
                return;
            }
            const form = radio.closest('[data-star-rating-form]');
            const selected = parseInt(radio.value, 10);
            form.querySelectorAll('[data-star-value]').forEach(function (starEl) {
                const val = parseInt(starEl.getAttribute('data-star-value'), 10);
                starEl.classList.toggle('bg-amber-100', val <= selected);
                starEl.classList.toggle('border-amber-500', val <= selected);
                starEl.classList.toggle('opacity-40', val > selected);
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
