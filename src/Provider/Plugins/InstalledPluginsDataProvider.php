<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\Telemetry\Provider\Plugins;

use Composer\InstalledVersions;
use Sylius\Telemetry\DataProvider\DataProviderInterface;
use Sylius\Telemetry\DTO\Plugins\InstalledPluginsData;
use Sylius\Telemetry\DTO\Plugins\PluginData;
use Sylius\Telemetry\DTO\TelemetryDataInterface;

/** @internal */
final class InstalledPluginsDataProvider implements DataProviderInterface
{
    private const PACKAGIST_NOTIFICATION_URL = 'https://packagist.org/downloads/';

    /** @var string */
    private $projectDir;

    public function __construct(string $projectDir)
    {
        $this->projectDir = $projectDir;
    }

    public function provide(): TelemetryDataInterface
    {
        if (!class_exists(InstalledVersions::class)) {
            return new InstalledPluginsData();
        }

        $publicPackages = array_flip($this->getPublicPackageNames());
        $syliusPlugins = array_unique(InstalledVersions::getInstalledPackagesByType('sylius-plugin'));

        $plugins = [];
        foreach ($syliusPlugins as $name) {
            if (!isset($publicPackages[$name])) {
                continue;
            }

            $plugins[] = new PluginData(
                $name,
                InstalledVersions::getPrettyVersion($name) ?? 'unknown'
            );
        }

        return new InstalledPluginsData(...$plugins);
    }

    /** @return list<string> */
    private function getPublicPackageNames(): array
    {
        $lockPath = $this->projectDir . '/composer.lock';

        if (!file_exists($lockPath) || !($content = file_get_contents($lockPath))) {
            return [];
        }

        $lock = json_decode($content, true);

        $names = [];
        foreach ($lock['packages'] ?? [] as $package) {
            if (($package['notification-url'] ?? '') === self::PACKAGIST_NOTIFICATION_URL) {
                $names[] = $package['name'];
            }
        }

        return $names;
    }
}
