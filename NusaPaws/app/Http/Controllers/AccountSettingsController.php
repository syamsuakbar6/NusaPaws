<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountSettingsController extends Controller
{
    /**
     * Display the authenticated user's account and security settings page.
     */
    public function edit(Request $request): View
    {
        return view('account.settings', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update basic profile information.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25', Rule::unique('users', 'phone')->ignore($user->id)],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update($validated);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update the authenticated user's password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return back()->with('success', 'Password akun berhasil diubah.');
    }

    /**
     * Update the authenticated user's email address.
     * Supports verifying either by old email or registered phone if old email is forgotten.
     *
     * @throws ValidationException
     */
    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $forgotOldEmail = $request->boolean('forgot_old_email');

        $rules = [
            'current_password' => ['required', 'current_password'],
            'new_email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ];

        if ($forgotOldEmail) {
            $rules['phone'] = ['required', 'string', 'max:25'];
        } else {
            $rules['old_email'] = ['required', 'string', 'email'];
        }

        $validated = $request->validate($rules);

        if ($forgotOldEmail) {
            if ($user->phone === null || trim((string) $validated['phone']) !== $user->phone) {
                throw ValidationException::withMessages([
                    'phone' => 'Nomor HP tidak sesuai dengan nomor yang terdaftar pada akun ini.',
                ]);
            }
        } else {
            if (Str::lower($validated['old_email']) !== Str::lower($user->email)) {
                throw ValidationException::withMessages([
                    'old_email' => 'Email lama tidak sesuai dengan email akun Anda saat ini.',
                ]);
            }
        }

        $user->forceFill([
            'email' => $validated['new_email'],
            'pending_email' => null,
            'pending_email_token' => null,
        ])->save();

        return back()->with('success', "Email berhasil diganti menjadi {$user->email}.");
    }
}
