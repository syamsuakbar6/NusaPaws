<?php

namespace App\Http\Controllers;

use App\Models\GroomingService;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /**
     * Display the active product catalog with search and category filtering.
     */
    public function products(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        $categories = Product::query()
            ->where('is_active', true)
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $products = Product::query()
            ->where('is_active', true)
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', function ($query) use ($category): void {
                $query->where('category', $category);
            })
            ->latest()
            ->get();

        return view('catalog.products', [
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $category,
        ]);
    }

    /**
     * Display active grooming services along with customer pets if authenticated.
     */
    public function grooming(Request $request): View
    {
        $services = GroomingService::query()
            ->with('outlet')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('is_active', true)
            ->latest()
            ->get();

        $pets = $request->user() !== null
            ? $request->user()->pets()->orderBy('name')->get()
            : collect();

        return view('catalog.grooming', [
            'services' => $services,
            'pets' => $pets,
        ]);
    }
}
