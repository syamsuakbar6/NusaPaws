@props([
    'action',
    'title',
    'existingReview' => null,
])

<div class="rounded-xl border border-amber-100 bg-amber-50/40 p-4 space-y-3">
    <p class="text-sm font-semibold text-slate-900">{{ $title }}</p>

    @if ($existingReview)
        <div class="space-y-1 text-sm">
            <p class="text-amber-600 font-semibold" aria-label="Rating {{ $existingReview->rating }} dari 5">
                {{ str_repeat('⭐', (int) $existingReview->rating) }}
                <span class="ml-1 text-xs text-slate-600">({{ $existingReview->rating }}/5)</span>
            </p>
            @if ($existingReview->comment)
                <p class="text-slate-700">"{{ $existingReview->comment }}"</p>
            @endif
            <p class="text-xs text-slate-500">
                Dikirim pada {{ $existingReview->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
            </p>
        </div>
    @else
        <form method="POST" action="{{ $action }}" class="space-y-3" data-star-rating-form>
            @csrf

            <div>
                <span class="mb-1 block text-xs font-medium text-slate-700">Beri Rating Bintang (1–5) *</span>
                <div class="flex items-center gap-1.5" role="radiogroup" aria-label="Rating bintang">
                    @for ($star = 1; $star <= 5; $star++)
                        <label class="cursor-pointer">
                            <input
                                type="radio"
                                name="rating"
                                value="{{ $star }}"
                                class="sr-only"
                                @checked(old('rating', 5) == $star)
                                required
                            >
                            <span
                                data-star-value="{{ $star }}"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-amber-200 bg-white text-lg transition hover:scale-105"
                                title="{{ $star }} bintang"
                            >⭐</span>
                        </label>
                    @endfor
                </div>
                @error('rating')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-700">Komentar / Ulasan</label>
                <textarea
                    name="comment"
                    rows="2"
                    placeholder="Bagikan pengalaman Anda..."
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
                >{{ old('comment') }}</textarea>
                @error('comment')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                Kirim Rating &amp; Ulasan
            </button>
        </form>
    @endif
</div>
