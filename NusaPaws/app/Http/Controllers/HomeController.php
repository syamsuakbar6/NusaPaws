<?php

namespace App\Http\Controllers;

use App\Models\GroomingService;
use App\Models\Outlet;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Display the application home page with featured catalog and outlet highlights.
     */
    public function index(): View
    {
        return view('welcome', [
            'featuredProducts' => Product::query()
                ->where('is_active', true)
                ->withAvg('reviews', 'rating')
                ->withCount('reviews')
                ->latest()
                ->limit(4)
                ->get(),
            'featuredServices' => GroomingService::query()
                ->with('outlet')
                ->where('is_active', true)
                ->latest()
                ->limit(3)
                ->get(),
            'outlets' => Outlet::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get(),
        ]);
    }
}
