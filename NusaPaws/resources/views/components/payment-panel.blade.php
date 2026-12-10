@props(['payment'])

@php
    $canUpload = in_array($payment->status, [\App\Enums\PaymentStatus::Pending, \App\Enums\PaymentStatus::Rejected], true);
    $channelDetails = \App\Services\PaymentService::channelDetails($payment->payment_method, $payment->payment_channel);
    $midtransReady = \App\Services\MidtransService::isConfigured();
@endphp

<div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Informasi &amp; Verifikasi Pembayaran</h2>
            <p class="text-xs text-slate-500 font-mono">{{ $payment->payment_code }}</p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $payment->status->badgeClasses() }}">
            {{ $payment->status->label() }}
        </span>
    </div>

    <dl class="grid grid-cols-2 gap-3 text-sm">
        <div>
            <dt class="text-slate-500">Metode &amp; Channel</dt>
            <dd class="font-medium text-slate-900">{{ $channelDetails['method_label'] }} ({{ $channelDetails['channel_key'] }})</dd>
        </div>
        <div>
            <dt class="text-slate-500">Total Tagihan</dt>
            <dd class="font-bold text-amber-700">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</dd>
        </div>
        @if ($payment->gateway_transaction_id)
            <div class="col-span-2">
                <dt class="text-slate-500">ID Transaksi Midtrans</dt>
                <dd class="font-mono text-xs font-semibold text-slate-800">{{ $payment->gateway_transaction_id }}</dd>
            </div>
        @endif
        @if ($payment->paid_at)
            <div>
                <dt class="text-slate-500">Waktu Unggah/Bayar</dt>
                <dd class="font-medium text-slate-900">{{ $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</dd>
            </div>
        @endif
        @if ($payment->verified_at)
            <div>
                <dt class="text-slate-500">Diverifikasi Pada</dt>
                <dd class="font-medium text-slate-900">{{ $payment->verified_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</dd>
            </div>
        @endif
    </dl>

    {{-- Pembayaran Otomatis Midtrans Sandbox --}}
    @if ($canUpload)
        <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-bold text-indigo-950">Bayar Otomatis via Midtrans (QRIS / VA / E-Wallet)</p>
                <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-800">
                    {{ config('payments.midtrans.is_production') ? 'Live' : 'Sandbox' }}
                </span>
            </div>

            @if ($midtransReady)
                <p class="text-xs text-indigo-900/80">
                    Pilih metode pembayaran otomatis di popup Midtrans. Status langsung berubah <strong>Lunas</strong> dan tombol <strong>Cetak Struk</strong> aktif tanpa menunggu verifikasi manual.
                </p>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        data-midtrans-pay="{{ route('payments.midtrans.token', $payment) }}"
                        data-midtrans-sync="{{ route('payments.midtrans.sync', $payment) }}"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer"
                    >
                        Bayar Sekarang dengan Midtrans
                    </button>

                    @if ($payment->gateway_provider === 'midtrans')
                        <form method="POST" action="{{ route('payments.midtrans.sync', $payment) }}">
                            @csrf
                            <button type="submit" class="rounded-xl border border-indigo-300 bg-white px-4 py-2.5 text-xs font-semibold text-indigo-800 hover:bg-indigo-100 transition cursor-pointer">
                                Periksa Status Midtrans
                            </button>
                        </form>
                    @endif
                </div>
                <p data-midtrans-error class="hidden text-xs font-medium text-rose-700"></p>
            @else
                <p class="text-xs text-indigo-900/80">
                    Gateway Midtrans siap digunakan setelah <code>MIDTRANS_SERVER_KEY</code> dan <code>MIDTRANS_CLIENT_KEY</code> diisi di file <code>.env</code>. Sementara itu Anda dapat menggunakan pembayaran manual di bawah ini.
                </p>
            @endif
        </div>
    @endif

    @if ($canUpload && $payment->payment_method !== 'midtrans')
        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 space-y-2 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold text-amber-900">Tujuan Pembayaran Manual: {{ $channelDetails['label'] }}</span>
                <span class="font-bold text-amber-800">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-mono text-base font-bold text-slate-900" data-copy-target>{{ $channelDetails['account_number'] }}</span>
                <button
                    type="button"
                    data-copy-text="{{ $channelDetails['account_number'] }}"
                    class="rounded-lg border border-amber-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 cursor-pointer"
                >
                    Salin Nomor
                </button>
            </div>
            <p class="text-slate-700">a.n. <strong>{{ $channelDetails['account_name'] }}</strong></p>
            <p class="text-slate-600">{{ $channelDetails['instructions'] }}</p>

            @if (! empty($channelDetails['qr_image']) && file_exists(public_path($channelDetails['qr_image'])))
                <div class="pt-2">
                    <img src="{{ asset($channelDetails['qr_image']) }}" alt="QRIS NusaPaws" class="h-44 w-44 rounded-xl border border-amber-200 bg-white p-1.5 object-contain">
                </div>
            @endif
        </div>
    @endif

    @if ($payment->status === \App\Enums\PaymentStatus::AwaitingVerification)
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-900">
            Bukti pembayaran Anda sudah diterima dan sedang menunggu verifikasi Admin. Tombol <strong>Cetak Struk</strong> akan aktif otomatis setelah pembayaran disetujui.
        </div>
    @endif

    @if ($payment->rejection_reason)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <strong>Keterangan Penolakan / Kedaluwarsa:</strong> {{ $payment->rejection_reason }}
        </div>
    @endif

    @if ($payment->proof_image_path)
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-600">Foto Bukti Pembayaran Terunggah:</p>
                <a href="{{ route('payments.proof.show', $payment) }}" target="_blank" class="text-xs font-semibold text-amber-700 hover:text-amber-800">
                    Buka Ukuran Penuh &rarr;
                </a>
            </div>
            <img
                src="{{ route('payments.proof.show', $payment) }}"
                alt="Bukti pembayaran {{ $payment->payment_code }}"
                class="max-h-56 w-full rounded-xl border border-slate-200 bg-white object-contain"
            >
        </div>
    @endif

    @if ($canUpload)
        <details class="border-t border-slate-100 pt-3" @if ($payment->payment_method !== 'midtrans') open @endif>
            <summary class="cursor-pointer text-xs font-semibold text-slate-700 hover:text-amber-700">
                Atau Unggah Foto Bukti Pembayaran Manual
            </summary>

            <form method="POST" action="{{ route('payments.proof.upload', $payment) }}" enctype="multipart/form-data" class="mt-3 space-y-4">
                @csrf

                <x-payment-method-selector
                    :selectedMethod="$payment->payment_method"
                    :selectedChannel="$payment->payment_channel"
                    :showInstructions="false"
                />

                <div>
                    <label for="proof_image" class="mb-1 block text-xs font-medium text-slate-700">
                        Upload Foto Bukti Pembayaran (JPG/PNG/WebP, maks. 2MB) <span class="text-rose-600">*</span>
                    </label>
                    <input id="proof_image" name="proof_image" type="file" accept="image/*" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    @error('proof_image')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                    Kirim Bukti Pembayaran Manual
                </button>
            </form>
        </details>
    @endif
</div>

@once
@push('scripts')
@if (\App\Services\MidtransService::isConfigured())
<script src="{{ \App\Services\MidtransService::snapJsUrl() }}" data-client-key="{{ \App\Services\MidtransService::clientKey() }}"></script>
@endif
<script>
    document.addEventListener('click', async function (event) {
        const copyBtn = event.target.closest('[data-copy-text]');
        if (copyBtn && navigator.clipboard) {
            const text = copyBtn.getAttribute('data-copy-text');
            navigator.clipboard.writeText(text).then(function () {
                const original = copyBtn.textContent;
                copyBtn.textContent = 'Tersalin!';
                setTimeout(function () {
                    copyBtn.textContent = original;
                }, 1500);
            });
            return;
        }

        const payBtn = event.target.closest('[data-midtrans-pay]');
        if (!payBtn) {
            return;
        }

        const tokenUrl = payBtn.getAttribute('data-midtrans-pay');
        const syncUrl = payBtn.getAttribute('data-midtrans-sync');
        const errorBox = payBtn.closest('div').parentElement.querySelector('[data-midtrans-error]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (errorBox) {
            errorBox.classList.add('hidden');
            errorBox.textContent = '';
        }

        const originalLabel = payBtn.textContent;
        payBtn.disabled = true;
        payBtn.textContent = 'Mempersiapkan Midtrans...';

        try {
            const res = await fetch(tokenUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const data = await res.json();
            if (!res.ok || !data.snap_token || !window.snap) {
                throw new Error(data.message || 'Gagal membuka popup Midtrans.');
            }

            const syncAndReload = async function () {
                await fetch(syncUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                window.location.reload();
            };

            window.snap.pay(data.snap_token, {
                onSuccess: syncAndReload,
                onPending: syncAndReload,
                onError: syncAndReload,
                onClose: function () {
                    payBtn.disabled = false;
                    payBtn.textContent = originalLabel;
                },
            });
        } catch (err) {
            if (errorBox) {
                errorBox.textContent = err.message || 'Terjadi kesalahan saat menghubungi Midtrans.';
                errorBox.classList.remove('hidden');
            }
            payBtn.disabled = false;
            payBtn.textContent = originalLabel;
        }
    });
</script>
@endpush
@endonce
