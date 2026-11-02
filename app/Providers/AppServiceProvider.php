<?php

declare(strict_types=1);

namespace App\Providers;

use App\OpenApi\AbilityMiddlewareExtension;
use Dedoc\Scramble\Configuration\OperationTransformers;
use Dedoc\Scramble\Scramble;
use Illuminate\Database\Eloquent\Model;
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
        Model::preventLazyLoading(! $this->app->isProduction());

        Scramble::configure()->withOperationTransformers(
            fn (OperationTransformers $transformers) => $transformers->prepend(AbilityMiddlewareExtension::class),
        );
    }
}
