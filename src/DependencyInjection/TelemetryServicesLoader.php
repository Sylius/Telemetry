<?php

declare(strict_types=1);

namespace Sylius\Telemetry\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

/** @internal */
final class TelemetryServicesLoader
{
    private const VERSION_PARAMETER = 'sylius_core.telemetry.sylius_version';

    private const ADMIN_ROUTE_PREFIX_PARAMETER = 'sylius_core.telemetry.admin_route_prefix';

    private const SENDER_CLASS_PARAMETER = 'sylius.telemetry.sender.class';

    private const ADMIN_ROUTE_PARAMETERS = [
        'sylius.security.api_admin_route',
        'sylius.security.new_api_admin_route',
    ];

    private const DEFAULT_ADMIN_ROUTE_PREFIX = '/api/v2/admin';

    private const DEFAULT_PARAMETERS = [
        'sylius_core.telemetry.salt' => '%kernel.secret%',
        'sylius_core.telemetry.url' => 'https://prism.sylius.com/telemetry',
        'sylius_core.telemetry.query_timeout' => 60000,
        'sylius_core.telemetry.business' => true,
        'sylius_core.telemetry.technical' => true,
        'sylius_core.telemetry.plugins' => true,
    ];

    public static function load(ContainerBuilder $container): void
    {
        $syliusVersion = $container->hasParameter(self::VERSION_PARAMETER)
            ? (string) $container->getParameter(self::VERSION_PARAMETER)
            : (new SyliusVersionResolver())->resolve();

        $senderClass = (new SenderClassResolver())->resolve($syliusVersion);
        if (null === $senderClass) {
            return;
        }

        if (!$container->hasParameter(self::VERSION_PARAMETER)) {
            $container->setParameter(self::VERSION_PARAMETER, $syliusVersion ?? 'unknown');
        }

        foreach (self::DEFAULT_PARAMETERS as $name => $value) {
            if (!$container->hasParameter($name)) {
                $container->setParameter($name, $value);
            }
        }

        if (!$container->hasParameter(self::ADMIN_ROUTE_PREFIX_PARAMETER)) {
            $container->setParameter(self::ADMIN_ROUTE_PREFIX_PARAMETER, self::resolveAdminRoutePrefix($container));
        }

        $container->setParameter(self::SENDER_CLASS_PARAMETER, $senderClass);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.php');
    }

    private static function resolveAdminRoutePrefix(ContainerBuilder $container): string
    {
        foreach (self::ADMIN_ROUTE_PARAMETERS as $parameter) {
            if ($container->hasParameter($parameter)) {
                return (string) $container->getParameter($parameter);
            }
        }

        return self::DEFAULT_ADMIN_ROUTE_PREFIX;
    }
}
