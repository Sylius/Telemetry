# UPGRADE FROM `1.1.0` TO `1.1.1`

## Telemetry classes marked as internal

All classes and interfaces in the `Sylius\Telemetry\` namespace are now marked as `@internal`, as they were
in Sylius core before the move. They are not covered by the backward compatibility promise and may change
in any release.

The only exceptions are the package entry points:

* `Sylius\Telemetry\TelemetryCompilerPass`,
* `Sylius\Telemetry\LoadTelemetryServicesPass`.

# UPGRADE FROM `1.0` TO `1.1`

## Telemetry moved from Sylius core to this package

Starting with 1.1, `sylius/telemetry` contains the complete telemetry implementation that was previously
shipped in Sylius core (`Sylius\Bundle\CoreBundle\Telemetry\*`, `Sylius\Component\Core\Telemetry\*`).
Sylius patch releases from 1.9 to 2.3 that require `sylius/telemetry ^1.1` no longer contain their own copy.

The collected data, the endpoint and the configuration are unchanged:

* `SYLIUS_TELEMETRY_ENABLED`, `SYLIUS_TELEMETRY_SALT`, `SYLIUS_TELEMETRY_QUERY_TIMEOUT` and the other
  `SYLIUS_TELEMETRY_*` environment variables work as before,
* the `sylius_core.telemetry` configuration node works as before,
* service ids (`sylius.telemetry.*`) and tags (`sylius.telemetry.*_data_provider`, `sylius.telemetry.collector`)
  are unchanged,
* telemetry is not loaded in the `dev` and `test` environments.

### Removed core classes

The internal classes from Sylius core have been removed without aliases. Their counterparts live in the
`Sylius\Telemetry\` namespace, e.g.:

* `Sylius\Component\Core\Telemetry\Sender\TelemetrySenderInterface` → `Sylius\Telemetry\Sender\TelemetrySenderInterface`
* `Sylius\Component\Core\Telemetry\DataProvider\DataProviderInterface` → `Sylius\Telemetry\DataProvider\DataProviderInterface`

### Requirements

* PHP `>=7.3`
* Symfony `^4.4 || ^5.2 || ^6.0 || ^7.1 || ^8.0`
* Doctrine DBAL `^2.7 || ^3.0 || ^4.0`, Doctrine ORM `^2.7 || ^3.0`
* Guzzle `^6.0 || ^7.0`
* `symfony/http-client` is used to send data on Sylius 1.12 and newer when available; Guzzle is used otherwise.
