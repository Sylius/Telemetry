# Sylius Telemetry

Using official Sylius plugins constitutes agreement to Sylius telemetry data collection. This package activates telemetry as a condition of using officially maintained plugins.

For details on what data is collected, see the [Telemetry RFC](https://github.com/Sylius/Sylius/issues/18588).

## Usage (for official plugin authors)

```php
use Sylius\Telemetry\TelemetryCompilerPass;

final class YourPlugin extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new TelemetryCompilerPass());
    }
}
```

## Backward compatibility

This package is the telemetry runtime used by Sylius and its official plugins. It is not meant to be extended
or used directly, so the [Sylius Backward Compatibility Promise](https://docs.sylius.com/the-book/organization/backward-compatibility-promise)
covers only:

* `Sylius\Telemetry\TelemetryCompilerPass` and `Sylius\Telemetry\LoadTelemetryServicesPass`,
* the configuration: the `SYLIUS_TELEMETRY_*` environment variables and the `sylius_core.telemetry` node.

Everything else, including all other classes and interfaces, service ids, tags and the format of the collected
data, is internal and may change in any release.
