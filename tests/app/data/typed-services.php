<?php

declare(strict_types=1);

namespace Syntatis\Tests;

use Psr\Container\ContainerInterface;

use function PHPStan\Testing\assertType;

class TypedServicesFoo
{
	public function doFoo(string $dynamicId): void
	{
		$container = new TypedServicesContainer();

		assertType('string', $container->get('other-service'));
		assertType('bool', $container->get('app.debug'));
		assertType('array{dsn: string, retries: int}', $container->get('app.config'));
		assertType(TypedServicesLogger::class, $container->get('logger'));
		assertType(TypedServicesLogger::class, $container->get(TypedServiceIds::LOGGER));
		assertType('int', $container->get(TypedServicesOverriddenService::class));
		assertType(TypedServicesBarService::class, $container->get(TypedServicesBarService::class));
		assertType(TypedServicesBarService::class, $container->get('Syntatis\Tests\TypedServicesBarService'));
		assertType('mixed', $container->get('unconfigured'));
		assertType('mixed', $container->get(TypedServiceIds::UNCONFIGURED));
		assertType('mixed', $container->get($dynamicId));

		$id = 'other-service';

		assertType('string', $container->get($id));
	}
}

class TypedServiceIds
{
	public const LOGGER = 'logger';
	public const UNCONFIGURED = 'unconfigured';
}

class TypedServicesBarService
{
}

class TypedServicesLogger
{
}

class TypedServicesOverriddenService
{
}

class TypedServicesContainer implements ContainerInterface
{
	/** @var array<string, mixed> */
	private array $services = [];

	public function get(string $id)
	{
		return $this->services[$id] ?? null;
	}

	public function has(string $id): bool
	{
		return isset($this->services[$id]);
	}
}
