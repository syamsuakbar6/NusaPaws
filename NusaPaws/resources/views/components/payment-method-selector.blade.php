@props([
    'selectedMethod' => 'transfer_bank',
    'selectedChannel' => 'BCA',
    'showInstructions' => true,
    'amount' => null,
])

@php
    $methods = \App\Services\PaymentService::methods();
    $currentMethod = old('payment_method', $selectedMethod);
    if (! isset($methods[$currentMethod])) {
        $currentMethod = array_key_first($methods);
    }
    $currentChannel = old('payment_channel', $selectedChannel);
    if (! isset($methods[$currentMethod]['channels'][$currentChannel])) {
        $currentChannel = array_key_first($methods[$currentMethod]['channels']);
    }
    $selectorId = 'pm-'.uniqid();
@endphp

<div id="{{ $selectorId }}" class="space-y-3" data-payment-selector>
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-700">Metode Pembayaran *</label>
            <select
                name="payment_method"
                data-payment-method
                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
            >
                @foreach ($methods as $methodKey => $methodData)
                    <option value="{{ $methodKey }}" @selected($currentMethod === $methodKey)>{{ $methodData['label'] }}</option>
                @endforeach
            </select>
            @error('payment_method')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium text-slate-700">Bank / Channel Tujuan *</label>
            <select
                name="payment_channel"
                data-payment-channel
                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
            >
                @foreach ($methods[$currentMethod]['channels'] as $channelKey => $channelData)
                    <option value="{{ $channelKey }}" @selected($currentChannel === $channelKey)>{{ $channelData['label'] }}</option>
                @endforeach
            </select>
            @error('payment_channel')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    @if ($showInstructions)
        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 text-xs space-y-1.5" data-payment-preview>
            @php
                $detail = \App\Services\PaymentService::channelDetails($currentMethod, $currentChannel);
            @endphp
            <div class="flex items-center justify-between gap-2">
                <span class="font-bold text-amber-900" data-preview-label>{{ $detail['label'] }}</span>
                @if ($amount !== null)
                    <span class="font-bold text-amber-800">Rp {{ number_format((float) $amount, 0, ',', '.') }}</span>
                @endif
            </div>
            <p class="font-mono text-sm font-bold text-slate-900" data-preview-account>{{ $detail['account_number'] }}</p>
            <p class="text-slate-700" data-preview-holder>a.n. {{ $detail['account_name'] }}</p>
            <p class="text-slate-600" data-preview-instructions>{{ $detail['instructions'] }}</p>
        </div>
    @endif
</div>

@once
@push('scripts')
<script>
    (function () {
        const paymentMethods = @json($methods);

        function refreshSelector(wrapper) {
            const methodSelect = wrapper.querySelector('[data-payment-method]');
            const channelSelect = wrapper.querySelector('[data-payment-channel]');
            if (!methodSelect || !channelSelect) {
                return;
            }

            const method = paymentMethods[methodSelect.value];
            if (!method || !method.channels) {
                return;
            }

            const prevChannel = channelSelect.value;
            channelSelect.innerHTML = '';

            Object.entries(method.channels).forEach(function ([key, data]) {
                const option = document.createElement('option');
                option.value = key;
                option.textContent = data.label;
                if (key === prevChannel) {
                    option.selected = true;
                }
                channelSelect.appendChild(option);
            });

            if (!method.channels[channelSelect.value]) {
                channelSelect.selectedIndex = 0;
            }

            updatePreview(wrapper);
        }

        function updatePreview(wrapper) {
            const preview = wrapper.querySelector('[data-payment-preview]');
            const methodSelect = wrapper.querySelector('[data-payment-method]');
            const channelSelect = wrapper.querySelector('[data-payment-channel]');
            if (!preview || !methodSelect || !channelSelect) {
                return;
            }

            const method = paymentMethods[methodSelect.value];
            const channel = method && method.channels ? method.channels[channelSelect.value] : null;
            if (!channel) {
                return;
            }

            preview.querySelector('[data-preview-label]').textContent = channel.label;
            preview.querySelector('[data-preview-account]').textContent = channel.account_number;
            preview.querySelector('[data-preview-holder]').textContent = 'a.n. ' + channel.account_name;
            preview.querySelector('[data-preview-instructions]').textContent = channel.instructions;
        }

        document.addEventListener('change', function (event) {
            const wrapper = event.target.closest('[data-payment-selector]');
            if (!wrapper) {
                return;
            }
            if (event.target.matches('[data-payment-method]')) {
                refreshSelector(wrapper);
            } else if (event.target.matches('[data-payment-channel]')) {
                updatePreview(wrapper);
            }
        });
    })();
</script>
@endpush
@endonce
