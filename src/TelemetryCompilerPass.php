<?php

declare(strict_types=1);

namespace Sylius\Telemetry;

use Sylius\Component\Core\Telemetry\TelemetrySendManagerInterface;
use Sylius\Telemetry\DependencyInjection\TelemetryServicesLoader;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class TelemetryCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if ($container->has('sylius.telemetry.send_manager')) {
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
        return interface_exists(TelemetrySendManagerInterface::class)
            || interface_exists(\Sylius\Telemetry\TelemetrySendManagerInterface::class);
    }
}
