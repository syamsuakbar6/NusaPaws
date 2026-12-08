<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GroomingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\GroomingBooking;
use App\Models\GroomingService;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Display the administrator overview dashboard.
     */
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'products_count' => Product::query()->count(),
                'services_count' => GroomingService::query()->count(),
                'pending_payments_count' => Payment::query()->where('status', PaymentStatus::AwaitingVerification)->count(),
                'orders_to_ship_count' => Order::query()->where('status', OrderStatus::Processing)->count(),
                'orders_received_count' => Order::query()->where('status', OrderStatus::Received)->count(),
                'active_grooming_count' => GroomingBooking::query()->whereIn('status', [GroomingStatus::Scheduled, GroomingStatus::InProgress])->count(),
            ],
            'recentOrders' => Order::query()->with(['user', 'payment'])->latest()->limit(5)->get(),
            'recentBookings' => GroomingBooking::query()->with(['user', 'pet', 'payment'])->latest()->limit(5)->get(),
        ]);
    }
}
