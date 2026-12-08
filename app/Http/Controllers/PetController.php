<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PetController extends Controller
{
    /**
     * Display the authenticated user's pets.
     */
    public function index(Request $request): View
    {
        $pets = $request->user()->pets()->latest()->get();

        return view('pets.index', [
            'pets' => $pets,
        ]);
    }

    /**
     * Store a new pet owned by the authenticated user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', 'string', 'max:60'],
            'breed' => ['nullable', 'string', 'max:80'],
            'age_months' => ['nullable', 'integer', 'min:1', 'max:360'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $request->user()->pets()->create($validated);

        return back()->with('success', 'Data hewan peliharaan berhasil ditambahkan.');
    }

    /**
     * Remove a pet owned by the authenticated user.
     */
    public function destroy(Request $request, Pet $pet): RedirectResponse
    {
        if ($pet->user_id !== $request->user()->id) {
            abort(403);
        }

        $pet->delete();

        return back()->with('success', 'Data hewan peliharaan berhasil dihapus.');
    }
}
