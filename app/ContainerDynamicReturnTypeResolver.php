<?php

declare(strict_types=1);

namespace Syntatis\PHPStan\Psr11;

use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Psr\Container\ContainerInterface;

use function count;
use function is_string;
use function ltrim;
use function str_ends_with;

final class ContainerDynamicReturnTypeResolver implements DynamicMethodReturnTypeExtension
{
	/** @phpstan-var class-string<ContainerInterface>|null */
	private ?string $interface;

	/** @var array<string, string> */
	private array $types;

	private TypeStringResolver $typeStringResolver;

	/** @param array<string, string> $types */
	public function __construct(TypeStringResolver $typeStringResolver, ?string $interface = null, array $types = [])
	{
		$this->typeStringResolver = $typeStringResolver;
		$this->interface = self::isContainerInterfaceString($interface) ? $interface : null;
		$this->types = $types;
	}

	/** @phpstan-assert-if-true class-string<ContainerInterface> $interface */
	private static function isContainerInterfaceString(?string $interface): bool
	{
		$interface = is_string($interface) ? ltrim($interface, '\\') : null;

		return $interface !== null && str_ends_with($interface, '\\' . ContainerInterface::class);
	}

	/** @phpstan-return class-string<ContainerInterface> */
	public function getClass(): string
	{
		return $this->interface ?? ContainerInterface::class;
	}

	public function isMethodSupported(MethodReflection $reflection): bool
	{
		return $reflection->getName() === 'get';
	}

	public function getTypeFromMethodCall(MethodReflection $reflection, MethodCall $methodCall, Scope $scope): Type
	{
		$args = $methodCall->getArgs();
		$variants = $reflection->getVariants();
		$defaultType = ParametersAcceptorSelector::selectFromArgs($scope, $args, $variants)->getReturnType();

		if (count($args) <= 0) {
			return $defaultType;
		}

		$argType = $scope->getType($args[0]->value);
		$resolvedTypes = [];

		foreach ($argType->getConstantStrings() as $constantString) {
			$resolvedTypes[] = $this->resolveType($constantString, $defaultType);
		}

		if ($resolvedTypes === []) {
			return $defaultType;
		}

		return TypeCombinator::union(...$resolvedTypes);
	}

	private function resolveType(ConstantStringType $constantString, Type $defaultType): Type
	{
		$value = $constantString->getValue();

		if (isset($this->types[$value])) {
			return $this->typeStringResolver->resolve($this->types[$value]);
		}

		if (! $constantString->isClassString()->yes()) {
			return $defaultType;
		}

		if ($value === ContainerInterface::class) {
			return $defaultType;
		}

		return new ObjectType($value);
	}
}
