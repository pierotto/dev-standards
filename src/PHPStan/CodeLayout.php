<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan;

/**
 * Tells the layer of a class from its namespace. The layer may come before the module
 * (`App\Domain\Order`) or after it (`App\Order\Domain`); the first layer in the name counts.
 */
final readonly class CodeLayout
{
    private const string LAYER = '#\\\(Domain|Application|Infrastructure)(?:\\\|$)#';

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

    public function isTest(string $className): bool
    {
        return \str_starts_with($className, $this->namespacePrefix . 'Tests\\');
    }

    public function isDomainOrApplication(string $className): bool
    {
        return $this->isOwn($className)
            && 1 === \preg_match(self::LAYER, $className, $match)
            && 'Infrastructure' !== $match[1];
    }

    public function isDataObject(string $className): bool
    {
        return 1 === \preg_match('#\\\(?:Dto|ValueObject)\\\#', $className);
    }

    public function isHttpView(string $className): bool
    {
        return \str_contains($className, '\\Http\\View\\');
    }
}
