<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Byrcsc\Cartographer\Commands\CheckCommand;
use Byrcsc\Cartographer\Commands\ErdCommand;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\ServiceProvider;

final class CartographerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cartographer.php', 'cartographer');

        $this->app->bind(DiagramExporter::class, MermaidCliExporter::class);

        $this->app->singleton(SchemaReader::class, function (): SchemaReader {
            $connection = $this->app->make(Repository::class)->get('cartographer.connection');

            return new SchemaReader(
                $this->app->make(DatabaseManager::class),
                is_string($connection) ? $connection : null,
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/cartographer.php' => $this->app->configPath('cartographer.php'),
            ], 'cartographer-config');

            $this->commands([
                CheckCommand::class,
                ErdCommand::class,
            ]);
        }
    }
}
