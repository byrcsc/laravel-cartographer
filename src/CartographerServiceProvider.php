<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Byrcsc\Cartographer\Commands\ErdCommand;
use Illuminate\Support\ServiceProvider;

final class CartographerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cartographer.php', 'cartographer');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/cartographer.php' => $this->app->configPath('cartographer.php'),
            ], 'cartographer-config');

            $this->commands([
                ErdCommand::class,
            ]);
        }
    }
}
