<?php

namespace App\Providers;

use App\Models\User;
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
        // Hak memutuskan pengajuan: pengelola dan admin.
        Gate::define('decide-bookings', fn (User $user) => $user->isPengelola());

        // Impor jadwal dari BAAK: hanya admin, karena bisa menimpa data jadwal.
        Gate::define('import-schedules', fn (User $user) => $user->isAdmin());
    }
}