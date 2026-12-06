<?php

namespace App\Providers;

use Illuminate\Database\Connectors\PostgresConnector;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('db.connector.pgsql', function (): PostgresConnector {
            return new class extends PostgresConnector
            {
                protected function getDsn(array $config)
                {
                    $dsn = parent::getDsn($config);

                    return isset($config['channel_binding'])
                        ? $dsn.';channel_binding='.$config['channel_binding']
                        : $dsn;
                }
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
