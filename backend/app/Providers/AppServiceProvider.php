<?php

namespace App\Providers;

use App\Models\InsurancePolicy;
use App\Policies\InsurancePolicyPolicy;
use App\Repositories\Contracts\PolicyRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\EloquentPolicyRepository;
use App\Repositories\EloquentUserRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            PolicyRepositoryInterface::class,
            EloquentPolicyRepository::class,
        );

        $this->app->bind(
            UserRepositoryInterface::class,
            EloquentUserRepository::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(InsurancePolicy::class, InsurancePolicyPolicy::class);

        // Previene consultas N+1 por lazy loading accidental en local y testing.
        Model::preventLazyLoading(! App::isProduction());
    }
}
