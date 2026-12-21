<?php

namespace App\Providers;

use App\Support\SchoolContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SchoolContext::class);
    }

    public function boot(): void
    {
        //
    }
}