<?php

declare(strict_types=1);

use Sylius\Telemetry\Cache\TelemetryCache;
use Sylius\Telemetry\Cache\TelemetryCacheInterface;
use Sylius\Telemetry\Collector\BusinessDataCollector;
use Sylius\Telemetry\Collector\PluginsDataCollector;
use Sylius\Telemetry\Collector\TechnicalDataCollector;
use Sylius\Telemetry\Collector\TelemetryDataCollectorInterface;
use Sylius\Telemetry\DataProvider\DataProviderInterface;
use Sylius\Telemetry\EventListener\TelemetryIndexSchemaListener;
use Sylius\Telemetry\EventListener\TelemetryListener;
use Sylius\Telemetry\EventListener\TelemetryNoticeListener;
use Sylius\Telemetry\Generator\InstallationIdGenerator;
use Sylius\Telemetry\Generator\InstallationIdGeneratorInterface;
use Sylius\Telemetry\Provider\Business\CountriesDataProvider;
use Sylius\Telemetry\Provider\Business\CurrenciesDataProvider;
use Sylius\Telemetry\Provider\Business\LocalesDataProvider;
use Sylius\Telemetry\Provider\Business\MetricsCountsDataProvider;
use Sylius\Telemetry\Provider\Business\OrdersBusinessDataProvider;
use Sylius\Telemetry\Provider\Business\PaymentMethodsDataProvider;
use Sylius\Telemetry\Provider\Business\ShippingMethodsDataProvider;
use Sylius\Telemetry\Provider\Plugins\InstalledPluginsDataProvider;
use Sylius\Telemetry\Provider\Technical\DatabasePlatformDataProvider;
use Sylius\Telemetry\Provider\Technical\EnvironmentDataProvider;
use Sylius\Telemetry\Provider\Technical\VersionDataProvider;
use Sylius\Telemetry\Query\TimeoutRunner;
use Sylius\Telemetry\Sender\TelemetrySenderInterface;
use Sylius\Telemetry\TelemetryOrchestrator;
use Sylius\Telemetry\TelemetryOrchestratorInterface;
use Sylius\Telemetry\TelemetrySendManager;
use Sylius\Telemetry\TelemetrySendManagerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;

use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $connection = new Reference('doctrine.dbal.default_connection');
    $timeoutRunner = new Reference('sylius.telemetry.query.timeout_runner');

    $services->set('sylius.telemetry.query.timeout_runner', TimeoutRunner::class)
        ->args(['%sylius_core.telemetry.query_timeout%']);

    $services->set('sylius.telemetry.installation_id_generator', InstallationIdGenerator::class)
        ->lazy(InstallationIdGeneratorInterface::class)
        ->args(['%sylius_core.telemetry.salt%']);

    $services->set('sylius.telemetry.data_provider.version', VersionDataProvider::class)
        ->lazy(DataProviderInterface::class)
        ->args(['%sylius_core.telemetry.sylius_version%'])
        ->tag('sylius.telemetry.technical_data_provider');

    $services->set('sylius.telemetry.data_provider.database_platform', DatabasePlatformDataProvider::class)
        ->lazy(DataProviderInterface::class)
        ->args([new Reference('doctrine')])
        ->tag('sylius.telemetry.technical_data_provider');

    $services->set('sylius.telemetry.data_provider.environment', EnvironmentDataProvider::class)
        ->lazy(DataProviderInterface::class)
        ->args(['%kernel.environment%'])
        ->tag('sylius.telemetry.technical_data_provider');

    $services->set('sylius.telemetry.collector.technical', TechnicalDataCollector::class)
        ->lazy(TelemetryDataCollectorInterface::class)
        ->args([
            tagged_iterator('sylius.telemetry.technical_data_provider'),
            '%sylius_core.telemetry.technical%',
        ])
        ->tag('sylius.telemetry.collector');

    $services->set('sylius.telemetry.data_provider.installed_plugins', InstalledPluginsDataProvider::class)
        ->args(['%kernel.project_dir%'])
        ->lazy(DataProviderInterface::class)
        ->tag('sylius.telemetry.plugins_data_provider');

    $services->set('sylius.telemetry.collector.plugins', PluginsDataCollector::class)
        ->lazy(TelemetryDataCollectorInterface::class)
        ->args([
            tagged_iterator('sylius.telemetry.plugins_data_provider'),
            '%sylius_core.telemetry.plugins%',
        ])
        ->tag('sylius.telemetry.collector');

    $services->set('sylius.telemetry.data_provider.locales', LocalesDataProvider::class)
        ->lazy(DataProviderInterface::class)
        ->args([$connection, $timeoutRunner, '%locale%'])
        ->tag('sylius.telemetry.business_data_provider');

    $businessProviders = [
        'currencies' => CurrenciesDataProvider::class,
        'payment_methods' => PaymentMethodsDataProvider::class,
        'shipping_methods' => ShippingMethodsDataProvider::class,
        'metrics_counts' => MetricsCountsDataProvider::class,
        'orders_business' => OrdersBusinessDataProvider::class,
        'countries' => CountriesDataProvider::class,
    ];

    foreach ($businessProviders as $name => $class) {
        $services->set('sylius.telemetry.data_provider.' . $name, $class)
            ->lazy(DataProviderInterface::class)
            ->args([$connection, $timeoutRunner])
            ->tag('sylius.telemetry.business_data_provider');
    }

    $services->set('sylius.telemetry.collector.business', BusinessDataCollector::class)
        ->lazy(TelemetryDataCollectorInterface::class)
        ->args([
            tagged_iterator('sylius.telemetry.business_data_provider'),
            '%sylius_core.telemetry.business%',
        ])
        ->tag('sylius.telemetry.collector');

    $services->set('sylius.telemetry.orchestrator', TelemetryOrchestrator::class)
        ->lazy(TelemetryOrchestratorInterface::class)
        ->args([
            new Reference('sylius.telemetry.installation_id_generator'),
            tagged_iterator('sylius.telemetry.collector'),
        ]);

    $services->set('sylius.telemetry.cache', TelemetryCache::class)
        ->lazy(TelemetryCacheInterface::class)
        ->args([new Reference('cache.app')]);

    $services->set('sylius.telemetry.send_manager', TelemetrySendManager::class)
        ->lazy(TelemetrySendManagerInterface::class)
        ->args([
            new Reference('sylius.telemetry.orchestrator'),
            new Reference('sylius.telemetry.cache'),
            new Reference('sylius.telemetry.sender'),
        ]);

    $services->set('sylius.telemetry.sender', '%sylius.telemetry.sender.class%')
        ->lazy(TelemetrySenderInterface::class)
        ->args(['%sylius_core.telemetry.url%']);

    $services->set('sylius.telemetry.listener', TelemetryListener::class)
        ->lazy()
        ->args([
            new Reference('sylius.telemetry.send_manager'),
            new Reference('sylius.telemetry.cache'),
            '%sylius_core.telemetry.admin_route_prefix%',
        ])
        ->tag('kernel.event_listener', ['event' => 'kernel.terminate', 'method' => 'onAdminAccess', 'priority' => -1024]);

    $services->set('sylius.telemetry.listener.index_schema', TelemetryIndexSchemaListener::class)
        ->args([$connection])
        ->tag('doctrine.event_listener', ['event' => 'postGenerateSchema']);

    $services->set('sylius.telemetry.listener.notice', TelemetryNoticeListener::class)
        ->args([new Reference('cache.app'), '%sylius_core.telemetry.sylius_version%'])
        ->tag('kernel.event_listener', ['event' => 'console.terminate', 'method' => 'onConsoleTerminate']);
};
