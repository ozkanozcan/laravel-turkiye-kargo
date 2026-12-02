<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use OzkanOzcan\LaravelTurkiyeKargo\Console\TrackCommand;

class KargoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/kargo.php', 'kargo');

        $this->app->singleton(Kargo::class);
        $this->app->alias(Kargo::class, 'kargo');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'kargo');

        if ($this->app['config']->get('kargo.load_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $config = $this->app['config'];

            if ($config->get('kargo.schedule.enabled', true)) {
                $schedule->command('kargo:track')
                    ->cron((string) $config->get('kargo.schedule.cron', '*/15 * * * *'))
                    ->withoutOverlapping();
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([TrackCommand::class]);

            $this->publishes([
                __DIR__ . '/../config/kargo.php' => config_path('kargo.php'),
            ], 'kargo-config');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'kargo-migrations');

            $this->publishes([
                __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/kargo'),
            ], 'kargo-lang');
        }
    }
}
