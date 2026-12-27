<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan;

use PHPStan\Analyser\Scope;

/**
 * Tells the layer of a class from its namespace. The layer may come before the module
 * (`App\Domain\Order`) or after it (`App\Order\Domain`); the first layer in the name counts. The last
 * part is the name of the class itself, so a namespace is passed with a trailing backslash.
 */
final readonly class CodeLayout
{
    public const string DOMAIN = 'Domain';

    public const string APPLICATION = 'Application';

    public const string INFRASTRUCTURE = 'Infrastructure';

    private const string LAYER = '#\\\(Domain|Application|Infrastructure)\\\#';

    private string $namespacePrefix;

    public function __construct(string $namespace)
    {
        $this->namespacePrefix = \trim($namespace, '\\') . '\\';
    }

    /**
     * A test is not own code here: it may set up whatever state it needs.
     */
    public function isOwn(string $className): bool
    {
        return \str_starts_with($className, $this->namespacePrefix) && !$this->isTest($className);
    }

    /**
     * The namespace covers what the class name does not: a function outside a class and an anonymous
     * class, whose generated name has no namespace. The class covers a trait used by a test.
     */
    public function isInTest(Scope $scope): bool
    {
        return $this->isTest($scope->getNamespace() . '\\')
            || ($scope->isInClass() && $this->isTest($scope->getClassReflection()->getName()));
    }

    public function isInOwnCode(Scope $scope): bool
    {
        return $this->isOwn($scope->getNamespace() . '\\') && !$this->isInTest($scope);
    }

    /**
     * An implementation of a `ClockInterface` is the one place that works with the real clock.
     */
    public function isInClock(Scope $scope): bool
    {
        if (!$scope->isInClass()) {
            return false;
        }

        foreach ($scope->getClassReflection()->getInterfaces() as $interface) {
            if (\str_ends_with($interface->getName(), '\\ClockInterface')) {
                return true;
            }
        }

        return false;
    }

    public function isDomainOrApplication(string $className): bool
    {
        return \in_array($this->findLayer($className), [self::DOMAIN, self::APPLICATION], true);
    }

    /**
     * @return self::*|null null for a test, for a class from elsewhere and for own code without a layer
     */
    public function findLayer(string $className): ?string
    {
        if (!$this->isOwn($className) || 1 !== \preg_match(self::LAYER, $className, $match)) {
            return null;
        }

        return $match[1];
    }

    /**
     * The folder may also follow a module, as in `App\Application\Order\UseCase`.
     */
    public function isInApplicationFolder(string $className, string ...$folders): bool
    {
        return self::APPLICATION === $this->findLayer($className)
            && 1 === \preg_match('#\\\Application\\\(?:\w+\\\)*(?:' . \implode('|', $folders) . ')\\\#', $className);
    }

    public function isDataObject(string $className): bool
    {
        return 1 === \preg_match('#\\\(?:Dto|ValueObject)\\\#', $className);
    }

    public function isHttpView(string $className): bool
    {
        return \str_contains($className, '\\Http\\View\\');
    }

    private function isTest(string $className): bool
    {
        return \str_starts_with($className, $this->namespacePrefix . 'Tests\\');
    }
}
