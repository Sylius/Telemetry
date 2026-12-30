<?php

declare(strict_types=1);

namespace Sylius\Telemetry;

use Sylius\Telemetry\DependencyInjection\TelemetryServicesLoader;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class TelemetryCompilerPass implements CompilerPassInterface
{
    private const ENABLED_PARAMETER = 'sylius_core.telemetry.enabled';

    public function process(ContainerBuilder $container): void
    {
        if ($container->has('sylius.telemetry.send_manager')) {
            return;
        }

        // Same opt-out as core's LoadTelemetryServicesPass. Legacy cores do not
        // define the parameter; there the behaviour is unchanged.
        if ($container->hasParameter(self::ENABLED_PARAMETER) && !$container->getParameter(self::ENABLED_PARAMETER)) {
            return;
        }

        if (!$this->isTelemetrySupported()) {
            return;
        }

        $env = (string) $container->getParameter('kernel.environment');
        if (0 === strpos($env, 'dev') || 0 === strpos($env, 'test')) {
            return;
        }

        TelemetryServicesLoader::load($container);
    }

    protected function isTelemetrySupported(): bool
    {
        return interface_exists(\Sylius\Component\Core\Telemetry\TelemetrySendManagerInterface::class)
            || interface_exists(\Sylius\Telemetry\TelemetrySendManagerInterface::class);
    }
}
