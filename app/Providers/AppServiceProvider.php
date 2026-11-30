<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer(['layouts.*', 'auth.*', 'pos', 'invoices.receipt', 'settings', 'menu.*', 'account.*', 'driver', 'online-orders'], function ($view) {
            $view->with('shop', Setting::shop());
        });
    }
}
