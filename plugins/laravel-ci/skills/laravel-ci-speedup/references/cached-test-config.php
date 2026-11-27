<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;

/**
 * Loads config/*.php once per PHP process and environment, then reuses the array on the next boots.
 *
 * Usage in Tests\TestCase::createApplication(), before bootstrapping the kernel:
 *     CachedTestConfig::apply($app);
 *
 * A test that changes env variables at runtime gets a new fingerprint, hence a fresh load.
 */
final class CachedTestConfig
{
    /** @var array<string, array<string, mixed>> Raw config per environment fingerprint. */
    public static array $items = [];

    public static function apply(Application $app): void
    {
        $app->instance(LoadConfiguration::class, new class extends LoadConfiguration
        {
            protected function loadConfigurationFiles(Application $app, Repository $repository): void
            {
                $key = CachedTestConfig::fingerprint();

                if (! isset(CachedTestConfig::$items[$key])) {
                    parent::loadConfigurationFiles($app, $repository);
                    CachedTestConfig::$items[$key] = $repository->all();

                    return;
                }

                foreach (CachedTestConfig::$items[$key] as $name => $value) {
                    $repository->set($name, $value);
                }
            }
        });
    }

    public static function fingerprint(): string
    {
        $server = $_SERVER;
        unset($server['REQUEST_TIME'], $server['REQUEST_TIME_FLOAT']);

        return hash('xxh3', serialize($_ENV).serialize($server).serialize(getenv()));
    }
}
