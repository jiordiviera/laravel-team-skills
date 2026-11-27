<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\PackageManifest;

/**
 * Leaves out service providers that most tests never use (admin panel, dev tools, dashboards).
 *
 * Usage in Tests\TestCase::createApplication(), before bootstrapping the kernel:
 *
 *     $app = require Application::inferBasePath().'/bootstrap/app.php';
 *     if (LightBoot::needed(static::class)) {
 *         LightBoot::apply($app);
 *     }
 *     $app->make(Kernel::class)->bootstrap();
 */
final class LightBoot
{
    /** Provider class prefixes skipped in light mode. Adapt to your app. */
    private const SKIPPED = [
        'Filament\\',
        'Livewire\\',
        'Laravel\\Horizon\\',
        'Laravel\\Telescope\\',
        'Laravel\\Pail\\',
        'App\\Providers\\Filament\\',
    ];

    /** Test classes outside tests/Feature/Filament that still need everything. */
    private const FULL_BOOT_CLASSES = [
        // '\\Admin\\SomeControllerTest',
    ];

    public static function needed(string $testClass): bool
    {
        if (getenv('TEST_FULL_BOOT') === '1' || str_contains($testClass, '\\Filament\\')) {
            return false;
        }

        foreach (self::FULL_BOOT_CLASSES as $fragment) {
            if (str_contains($testClass, $fragment)) {
                return false;
            }
        }

        return true;
    }

    public static function isSkipped(string $provider): bool
    {
        foreach (self::SKIPPED as $prefix) {
            if (str_starts_with($provider, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public static function apply(Application $app): void
    {
        // Package providers (composer "extra.laravel.providers").
        $app->instance(PackageManifest::class, new class(new Filesystem, $app->basePath(), $app->getCachedPackagesPath()) extends PackageManifest
        {
            public function providers(): array
            {
                return array_values(array_filter(
                    parent::providers(),
                    static fn (string $provider): bool => ! LightBoot::isSkipped($provider),
                ));
            }
        });

        // Providers listed by the app itself.
        $app->afterBootstrapping(LoadConfiguration::class, static function (Application $app): void {
            $app['config']->set('app.providers', array_values(array_filter(
                $app['config']->get('app.providers', []),
                static fn (string $provider): bool => ! self::isSkipped($provider),
            )));
        });

        // If a route file calls a macro registered by a skipped provider, stub it here, e.g.:
        // $app->afterResolving('router', fn ($router) => $router->macro('livewire', fn ($uri) => $router->get($uri, fn () => abort(404))));
    }
}
