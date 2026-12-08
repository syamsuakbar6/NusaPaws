<?php

namespace App\Providers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function (BladeView $view): void {
            $user = Auth::user();

            if ($user !== null && $user->isAdmin()) {
                $view->with('adminUnreadNotificationsCount', $user->unreadNotifications()->count());
                $view->with('adminUnreadNotifications', $user->unreadNotifications()->latest()->limit(8)->get());
            } else {
                $view->with('adminUnreadNotificationsCount', 0);
                $view->with('adminUnreadNotifications', collect());
            }
        });

        View::composer('admin.partials.nav', function (BladeView $view): void {
            $view->with(
                'adminPendingPaymentsCount',
                Payment::query()->where('status', PaymentStatus::AwaitingVerification)->count()
            );
        });
    }
}
