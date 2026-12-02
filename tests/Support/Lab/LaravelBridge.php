<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

/** Test-only hooks prepared for 01D. Loading this file does not load Laravel. */
final class LaravelBridge
{
    public static function install(object $app, string $profile, string $stage): void
    {
        $environment = __DIR__.'/environment';
        $app->useEnvironmentPath($environment);
        $app->loadEnvironmentFrom('.env.lab');
        $app->beforeBootstrapping('Illuminate\\Foundation\\Bootstrap\\LoadEnvironmentVariables',
            static function ($app) use ($environment): void {
                Preflight::environmentFile($app->environmentFilePath());
                $alternatives = array_values(array_diff(scandir($environment), ['.', '..', '.env.lab']));
                Preflight::files($app->environmentFilePath(), $environment.'/.env.lab',
                    [$app->getCachedConfigPath(), $app->basePath('bootstrap/cache/config.php')], $alternatives);
            });
        $app->beforeBootstrapping('Illuminate\\Foundation\\Bootstrap\\LoadConfiguration',
            static function ($app): void {
                Preflight::environmentFile($app->environmentFilePath());
                // Must run before LoadConfiguration can require cached PHP.
                Preflight::files($app->environmentFilePath(), __DIR__.'/environment/.env.lab',
                    [$app->getCachedConfigPath(), $app->basePath('bootstrap/cache/config.php')], []);
            });
        $app->afterBootstrapping('Illuminate\\Foundation\\Bootstrap\\LoadConfiguration',
            static function ($app) use ($profile, $stage): void {
                // Replace the general declarations with ONE test-only connection.
                // No .env of the project participates; no fallback to the old config.
                $database = ['default' => 'lab', 'connections' => [
                    'lab' => Profile::connection($profile, $stage),
                ]];
                Preflight::database($database, $profile, $stage);
                $app['config']->set('database', $database);
                $app['config']->set('cache.default', 'array');
                $app['config']->set('session.driver', 'array');
                $app['config']->set('mail.default', 'array');
                $app['config']->set('queue.default', 'null');
                $app['config']->set('broadcasting.default', 'null');
                // No providers can boot before the campaign acceptance gate.
                Campaign::requireEnabled($profile);
            });
        $app->extend('db.factory', static fn ($factory, $container) => new GuardedFactory($container, $profile, $stage));
        $app->make('events')->listen('Illuminate\\Console\\Events\\CommandStarting',
            static function ($event) use ($profile, $stage): void {
                Operation::command($profile, $stage, (string) $event->command);
            });
    }

    public static function traits(array $traits, string $profile): void
    {
        if ($profile === 'pg-functional') {
            foreach (['RefreshDatabase', 'DatabaseMigrations', 'DatabaseTruncation'] as $trait) {
                if (in_array('Illuminate\\Foundation\\Testing\\'.$trait, $traits, true)) {
                    throw new Denied('POSTGRES_DESTRUCTIVE_TRAIT');
                }
            }
        }
    }
}
