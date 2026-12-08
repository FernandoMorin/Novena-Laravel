<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('staff', fn (User $user) => $user->isStaff());
        Gate::define('manage-orders', fn (User $user) => $user->hasRole('admin', 'ventas'));
        Gate::define('manage-stock', fn (User $user) => $user->hasRole('admin', 'almacen'));
        // Carrito y pedidos son para visitantes y clientes, no para los empleados.
        Gate::define('customer', fn (?User $user) => ! $user?->isStaff());
        Paginator::useBootstrapFive();
    }
}
