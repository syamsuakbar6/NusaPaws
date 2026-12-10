@props(['payment'])

<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-mono text-slate-500">{{ $payment->payment_code }}</span>
        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $payment->status->badgeClasses() }}">
            {{ $payment->status->label() }}
        </span>
    </div>

    <p class="text-xs text-slate-600">
        Metode: <strong>{{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}</strong>
        {{ $payment->payment_channel ? "({$payment->payment_channel})" : '' }}
        &bull; Nominal: <strong class="text-amber-700">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong>
    </p>
    @if ($payment->gateway_transaction_id)
        <p class="text-[11px] font-mono text-indigo-700">ID Midtrans: {{ $payment->gateway_transaction_id }}</p>
    @endif

    @if ($payment->proof_image_path)
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-medium text-slate-600">Foto Bukti Bayar:</span>
                <a href="{{ route('payments.proof.show', $payment) }}" target="_blank" class="text-[11px] font-semibold text-amber-700 hover:underline">
                    Buka Penuh &rarr;
                </a>
            </div>
            <img
                src="{{ route('payments.proof.show', $payment) }}"
                alt="Bukti pembayaran {{ $payment->payment_code }}"
                class="max-h-44 w-full rounded-lg border border-slate-200 bg-white object-contain"
            >
        </div>
    @else
        <p class="text-xs italic text-slate-500">Pelanggan belum mengunggah foto bukti pembayaran.</p>
    @endif

    @if ($payment->status !== \App\Enums\PaymentStatus::Paid)
        <div class="space-y-2 border-t border-slate-100 pt-3">
            <form method="POST" action="{{ route('admin.payments.approve', $payment) }}">
                @csrf
                <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                    Setujui Pembayaran (Otomatis Lunas &amp; Proses)
                </button>
            </form>

            <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="flex flex-wrap gap-2">
                @csrf
                <input
                    name="rejection_reason"
                    type="text"
                    required
                    placeholder="Alasan penolakan bukti bayar..."
                    class="flex-1 min-w-[180px] rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                >
                <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                    Tolak
                </button>
            </form>
        </div>
    @endif
</div>
