<?php

declare(strict_types=1);

namespace Sylius\Telemetry\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sylius\Telemetry\TelemetryCompilerPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class TelemetryCompilerPassTest extends TestCase
{
    public function testItSkipsWhenTelemetryServicesAlreadyRegistered(): void
    {
        $container = $this->createContainer('prod');
        $container->register('sylius.telemetry.send_manager');

        (new TelemetryCompilerPass())->process($container);

        // No additional services loaded — send_manager was already there
        $this->assertTrue($container->has('sylius.telemetry.send_manager'));
        $this->assertFalse($container->has('sylius.telemetry.sender'));
    }

    public function testItSkipsInDevEnvironment(): void
    {
        $container = $this->createContainer('dev');

        (new TelemetryCompilerPass())->process($container);

        $this->assertFalse($container->has('sylius.telemetry.send_manager'));
    }

    public function testItSkipsInTestEnvironment(): void
    {
        $container = $this->createContainer('test');

        (new TelemetryCompilerPass())->process($container);

        $this->assertFalse($container->has('sylius.telemetry.send_manager'));
    }

    public function testItSkipsWhenTelemetryIsNotSupported(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);

        $pass = new class () extends TelemetryCompilerPass {
            protected function isTelemetrySupported(): bool
            {
                return false;
            }
        };
        $pass->process($container);

        $this->assertFalse($container->has('sylius.telemetry.send_manager'));
    }

    public function testItLoadsTelemetryServicesInProd(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);

        (new TelemetryCompilerPass())->process($container);

        $this->assertTrue($container->has('sylius.telemetry.send_manager'));
        $this->assertTrue($container->has('sylius.telemetry.sender'));
        $this->assertTrue($container->has('sylius.telemetry.listener'));
    }

    public function testItLoadsTelemetryServicesInStagingEnvironment(): void
    {
        $container = $this->createContainer('staging');
        $this->setTelemetryParameters($container);

        (new TelemetryCompilerPass())->process($container);

        $this->assertTrue($container->has('sylius.telemetry.send_manager'));
    }

    public function testItSkipsWhenTelemetryIsDisabledInSyliusCore(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);
        $container->setParameter('sylius_core.telemetry.enabled', false);

        (new TelemetryCompilerPass())->process($container);

        $this->assertFalse($container->has('sylius.telemetry.send_manager'));
        $this->assertFalse($container->has('sylius.telemetry.listener'));
    }

    public function testItLoadsTelemetryServicesWhenEnabledInSyliusCore(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);
        $container->setParameter('sylius_core.telemetry.enabled', true);

        (new TelemetryCompilerPass())->process($container);

        $this->assertTrue($container->has('sylius.telemetry.send_manager'));
    }

    public function testItDefinesParametersMissingInLegacySyliusCore(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);

        (new TelemetryCompilerPass())->process($container);

        $this->assertSame('/admin', $container->getParameter('sylius_core.telemetry.admin_route_prefix'));
        $this->assertNotSame('', $container->getParameter('sylius_core.telemetry.sylius_version'));
    }

    public function testItFallsBackToLegacyAdminApiRouteParameter(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);
        $container->getParameterBag()->remove('sylius.security.api_admin_route');
        $container->setParameter('sylius.security.new_api_admin_route', '/api/v2/admin');

        (new TelemetryCompilerPass())->process($container);

        $this->assertSame('/api/v2/admin', $container->getParameter('sylius_core.telemetry.admin_route_prefix'));
    }

    public function testItKeepsParametersDefinedByNewSyliusCore(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);
        $container->setParameter('sylius_core.telemetry.admin_route_prefix', '/custom-admin');
        $container->setParameter('sylius_core.telemetry.sylius_version', '2.2.7');

        (new TelemetryCompilerPass())->process($container);

        $this->assertSame('/custom-admin', $container->getParameter('sylius_core.telemetry.admin_route_prefix'));
        $this->assertSame('2.2.7', $container->getParameter('sylius_core.telemetry.sylius_version'));
    }

    public function testLoadedServicesCompileWithLegacySyliusCoreParameters(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);
        $container->setParameter('sylius_core.telemetry.query_timeout', 60000);
        $container->setParameter('kernel.environment', 'prod');

        (new TelemetryCompilerPass())->process($container);

        $resolved = $container->getParameterBag()->resolveValue(
            $container->getDefinition('sylius.telemetry.listener')->getArguments()[2],
        );
        $this->assertSame('/admin', $resolved);
        $this->assertIsString($container->getParameterBag()->resolveValue(
            $container->getDefinition('sylius.telemetry.data_provider.version')->getArguments()[0],
        ));
    }

    public function testItDefinesDefaultsForAllParametersMissingInSyliusCore(): void
    {
        $container = $this->createContainer('prod');
        $container->setParameter('kernel.secret', 'secret');

        (new TelemetryCompilerPass())->process($container);

        $this->assertSame('%kernel.secret%', $container->getParameter('sylius_core.telemetry.salt'));
        $this->assertSame('https://prism.sylius.com/telemetry', $container->getParameter('sylius_core.telemetry.url'));
        $this->assertSame(60000, $container->getParameter('sylius_core.telemetry.query_timeout'));
        $this->assertTrue($container->getParameter('sylius_core.telemetry.business'));
        $this->assertTrue($container->getParameter('sylius_core.telemetry.technical'));
        $this->assertTrue($container->getParameter('sylius_core.telemetry.plugins'));
        $this->assertSame('/api/v2/admin', $container->getParameter('sylius_core.telemetry.admin_route_prefix'));
    }

    public function testItDoesNotOverrideParametersDefinedBySyliusCore(): void
    {
        $container = $this->createContainer('prod');
        $this->setTelemetryParameters($container);
        $container->setParameter('sylius_core.telemetry.business', false);
        $container->setParameter('sylius_core.telemetry.query_timeout', 1000);

        (new TelemetryCompilerPass())->process($container);

        $this->assertSame('test-salt', $container->getParameter('sylius_core.telemetry.salt'));
        $this->assertFalse($container->getParameter('sylius_core.telemetry.business'));
        $this->assertSame(1000, $container->getParameter('sylius_core.telemetry.query_timeout'));
    }

    private function createContainer(string $environment): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', $environment);

        return $container;
    }

    private function setTelemetryParameters(ContainerBuilder $container): void
    {
        $container->setParameter('sylius_core.telemetry.salt', 'test-salt');
        $container->setParameter('sylius_core.telemetry.url', 'https://prism.sylius.com/telemetry');
        $container->setParameter('sylius_core.telemetry.technical', true);
        $container->setParameter('sylius_core.telemetry.plugins', true);
        $container->setParameter('sylius_core.telemetry.business', true);
        $container->setParameter('sylius.security.api_admin_route', '/admin');
        $container->setParameter('kernel.project_dir', '/tmp');
        $container->setParameter('locale', 'en');
    }
}
