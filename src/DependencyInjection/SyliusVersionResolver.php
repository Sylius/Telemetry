<?php

declare(strict_types=1);

namespace Sylius\Telemetry\DependencyInjection;

use Composer\InstalledVersions;

/** @internal */
final class SyliusVersionResolver
{
    private const VERSION_CONSTANTS = [
        'Sylius\Bundle\CoreBundle\SyliusCoreBundle::VERSION',
        'Sylius\Bundle\CoreBundle\Application\Kernel::VERSION',
    ];

    private const PACKAGES = [
        'sylius/sylius',
        'sylius/core-bundle',
    ];

    public function resolve(): ?string
    {
        foreach (self::VERSION_CONSTANTS as $constant) {
            if (\defined($constant)) {
                return (string) \constant($constant);
            }
        }

        foreach (self::PACKAGES as $package) {
            if (InstalledVersions::isInstalled($package)) {
                return (string) InstalledVersions::getPrettyVersion($package);
            }
        }

        return null;
    }
}
