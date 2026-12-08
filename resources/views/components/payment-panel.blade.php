@props(['payment'])

@php
    $canUpload = in_array($payment->status, [\App\Enums\PaymentStatus::Pending, \App\Enums\PaymentStatus::Rejected], true);
@endphp

<div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Informasi Pembayaran</h2>
            <p class="text-xs text-slate-500 font-mono">{{ $payment->payment_code }}</p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $payment->status->badgeClasses() }}">
            {{ $payment->status->label() }}
        </span>
    </div>

    <dl class="grid grid-cols-2 gap-3 text-sm">
        <div>
            <dt class="text-slate-500">Metode</dt>
            <dd class="font-medium text-slate-900">{{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }} {{ $payment->payment_channel ? "({$payment->payment_channel})" : '' }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Total Tagihan</dt>
            <dd class="font-bold text-amber-700">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</dd>
        </div>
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

    @if ($payment->rejection_reason)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <strong>Alasan Penolakan Admin:</strong> {{ $payment->rejection_reason }}
        </div>
    @endif

    @if ($payment->proof_image_path)
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
            <p class="mb-2 text-xs font-medium text-slate-600">Bukti Pembayaran Terunggah:</p>
            <a href="{{ route('payments.proof.show', $payment) }}" target="_blank" class="inline-flex items-center gap-2 text-sm font-semibold text-amber-700 hover:text-amber-800">
                Lihat Foto Bukti Pembayaran &rarr;
            </a>
        </div>
    @endif

    @if ($canUpload)
        <form method="POST" action="{{ route('payments.proof.upload', $payment) }}" enctype="multipart/form-data" class="space-y-3 border-t border-slate-100 pt-4">
            @csrf

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="payment_method" class="mb-1 block text-xs font-medium text-slate-700">Metode Pembayaran</label>
                    <select id="payment_method" name="payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="transfer_bank" @selected($payment->payment_method === 'transfer_bank')>Transfer Bank</option>
                        <option value="qris" @selected($payment->payment_method === 'qris')>QRIS</option>
                        <option value="ewallet" @selected($payment->payment_method === 'ewallet')>E-Wallet</option>
                    </select>
                </div>
                <div>
                    <label for="payment_channel" class="mb-1 block text-xs font-medium text-slate-700">Bank / Channel (BCA, QRIS, GoPay)</label>
                    <input id="payment_channel" name="payment_channel" type="text" value="{{ old('payment_channel', $payment->payment_channel) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: BCA / QRIS">
                </div>
            </div>

            <div>
                <label for="proof_image" class="mb-1 block text-xs font-medium text-slate-700">
                    Upload Foto Bukti Pembayaran (JPG/PNG/WebP, maks. 2MB) <span class="text-rose-600">*</span>
                </label>
                <input id="proof_image" name="proof_image" type="file" accept="image/*" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                @error('proof_image')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                Kirim Bukti Pembayaran
            </button>
        </form>
    @endif
</div>
