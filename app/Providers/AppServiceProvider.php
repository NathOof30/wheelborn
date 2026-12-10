<?php

namespace App\Providers;

use App\Support\CodexIconRegistry;
use App\Support\CodexPlates;
use App\View\Presenters\FolioCardPresenter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CodexIconRegistry::class);
        $this->app->singleton(CodexPlates::class);
        $this->app->singleton(FolioCardPresenter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
