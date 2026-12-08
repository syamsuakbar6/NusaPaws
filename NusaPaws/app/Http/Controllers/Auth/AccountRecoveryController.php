<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountRecoveryController extends Controller
{
    /**
     * Display the forgot-email recovery view.
     */
    public function create(): View
    {
        return view('auth.forgot-email');
    }

    /**
     * Recover or replace the account email using registered phone and password.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string'],
            'new_email' => ['nullable', 'string', 'lowercase', 'email', 'max:255'],
        ]);

        $throttleKey = 'recover-email|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'phone' => "Terlalu banyak percobaan pemulihan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = User::query()->where('phone', $validated['phone'])->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'phone' => 'Nomor HP atau password tidak cocok dengan akun manapun.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        if (! empty($validated['new_email'])) {
            $request->validate([
                'new_email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            ]);

            $user->forceFill([
                'email' => $validated['new_email'],
                'pending_email' => null,
                'pending_email_token' => null,
            ])->save();

            return redirect()->route('login')
                ->with('success', "Email akun berhasil diperbarui ke {$user->email}. Silakan masuk menggunakan email baru tersebut.");
        }

        return back()->with('recovered_email', $user->email)
            ->with('status', 'Verifikasi berhasil! Email terdaftar Anda ditampilkan di bawah.');
    }
}
