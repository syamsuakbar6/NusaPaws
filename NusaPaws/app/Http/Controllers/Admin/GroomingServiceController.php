<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GroomingService;
use App\Models\Outlet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GroomingServiceController extends Controller
{
    /**
     * Display a listing of grooming services.
     */
    public function index(): View
    {
        $services = GroomingService::query()->with('outlet')->latest()->get();

        return view('admin.grooming-services.index', [
            'services' => $services,
        ]);
    }

    /**
     * Show the form for creating a new grooming service.
     */
    public function create(): View
    {
        return view('admin.grooming-services.form', [
            'service' => new GroomingService(['is_active' => true, 'duration_minutes' => 60]),
            'outlets' => Outlet::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created grooming service.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateService($request);
        $validated['slug'] = $this->generateUniqueSlug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('grooming-services', 'public');
        }

        GroomingService::query()->create($validated);

        return redirect()->route('admin.grooming-services.index')
            ->with('success', 'Layanan grooming baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing a grooming service.
     */
    public function edit(GroomingService $groomingService): View
    {
        return view('admin.grooming-services.form', [
            'service' => $groomingService,
            'outlets' => Outlet::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified grooming service (including price).
     */
    public function update(Request $request, GroomingService $groomingService): RedirectResponse
    {
        $validated = $this->validateService($request);
        $validated['is_active'] = $request->boolean('is_active');

        if ($groomingService->name !== $validated['name']) {
            $validated['slug'] = $this->generateUniqueSlug($validated['name'], $groomingService->id);
        }

        if ($request->hasFile('image')) {
            if ($groomingService->image_path !== null && Storage::disk('public')->exists($groomingService->image_path)) {
                Storage::disk('public')->delete($groomingService->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('grooming-services', 'public');
        }

        $groomingService->update($validated);

        return redirect()->route('admin.grooming-services.index')
            ->with('success', "Layanan {$groomingService->name} berhasil diperbarui.");
    }

    /**
     * Soft-delete a grooming service while preserving booking history.
     */
    public function destroy(GroomingService $groomingService): RedirectResponse
    {
        $name = $groomingService->name;
        $groomingService->delete();

        return redirect()->route('admin.grooming-services.index')
            ->with('status', "Layanan {$name} berhasil dihapus.");
    }

    /**
     * Validate grooming service fields.
     *
     * @return array<string, mixed>
     */
    protected function validateService(Request $request): array
    {
        return $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    /**
     * Generate a unique slug for the grooming service.
     */
    protected function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (
            GroomingService::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
