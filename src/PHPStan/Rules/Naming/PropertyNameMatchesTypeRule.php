<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Naming;

use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\UnionType;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * A promoted constructor property is named after its type (`ClockInterface $clock`), or ends with
 * that name when a role has to be told apart (`$sourceRepository`).
 *
 * Checked in classes that take services (handlers, use cases, providers, …). Scalars, unions and types
 * outside the project, Symfony, Doctrine and PSR are skipped.
 *
 * @implements Rule<ClassMethod>
 */
final class PropertyNameMatchesTypeRule implements Rule
{
    private const string SERVICE_SUFFIX_PATTERN = '#(Handler|UseCase|Provider|Processor|Mapper|Factory|Resolver|Listener|Subscriber)$#';

    /**
     * Namespace prefixes that represent injected service types. Types outside
     * these prefixes (e.g. \DateTimeImmutable, Doctrine\Common\Collections\Collection
     * used as entity field helper, domain value objects) are skipped so entity
     * fields and data holders are not flagged.
     */
    private const array ALLOWED_NAMESPACE_PREFIXES = [
        'Symfony\\',
        'Doctrine\\',
        'Psr\\',
    ];

    /** @var array<string, string> cached file contents keyed by absolute path */
    private array $fileCache = [];

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ('__construct' !== $node->name->toString()) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if (!$this->isInScope($classReflection)) {
            return [];
        }

        $errors = [];
        foreach ($node->params as $param) {
            // Only constructor-promoted properties (have visibility flags).
            if (0 === $param->flags) {
                continue;
            }

            $error = $this->checkParam($param, $scope);
            if (null !== $error) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    private function isInScope(ClassReflection $classReflection): bool
    {
        $className = $classReflection->getName();
        if (!$this->codeLayout->isOwn($className)) {
            return false;
        }

        if ($classReflection->isAnonymous() || $classReflection->isInterface() || $classReflection->isTrait() || $classReflection->isEnum()) {
            return false;
        }

        $shortName = $classReflection->getNativeReflection()->getShortName();

        return 1 === \preg_match(self::SERVICE_SUFFIX_PATTERN, $shortName);
    }

    private function checkParam(Param $param, Scope $scope): ?IdentifierRuleError
    {
        if (!$param->var instanceof Node\Expr\Variable || !\is_string($param->var->name)) {
            return null;
        }

        $type = $param->type;
        if (null === $type) {
            return null;
        }

        // Skip union / intersection, too ambiguous.
        if ($type instanceof UnionType || $type instanceof IntersectionType) {
            return null;
        }

        if ($type instanceof NullableType) {
            $type = $type->type;
        }

        // Identifier == built-in/primitive scalar (string, int, bool, array, …).
        if ($type instanceof Identifier) {
            return null;
        }

        if (!$type instanceof Name) {
            return null;
        }

        $fqn = $type->toString();
        if (!$this->isAllowedNamespace($fqn)) {
            return null;
        }

        // Prefer the identifier as written in source (handles `use ... as Alias`,
        // the property should match the local alias, not the real class name).
        $writtenName = $this->readWrittenIdentifier($type, $scope);
        $shortName = null !== $writtenName ? $writtenName : $this->shortName($fqn);
        $expectedPropertyName = $this->expectedPropertyName($shortName);
        $actualName = $param->var->name;

        if ($actualName === $expectedPropertyName) {
            return null;
        }

        // Role disambiguation: property name ends with camelCased short name
        // (e.g. $sourceRepository for RepositoryInterface → expected "repository").
        if ($this->endsWithCamelCase($actualName, $expectedPropertyName)) {
            return null;
        }

        return RuleErrorBuilder::message(\sprintf(
            "Property '%s' must match camelCase of its type '%s', expected '%s'.",
            $actualName,
            $shortName,
            $expectedPropertyName,
        ))
            ->identifier('ddd.propertyNameMatchesType')
            ->line($param->getStartLine())
            ->build();
    }

    /**
     * Reads the identifier as it appears in source at the type node's start
     * position. This captures the local name (a `use ... as Alias` alias or the
     * short name written directly), not the resolved FQN. Returns null if the
     * position cannot be resolved or the file cannot be read.
     *
     * For traits PHPStan analyses the body in the context of each consuming
     * class, so `$scope->getFile()` would return the consumer; we use the
     * trait's source file instead.
     */
    private function readWrittenIdentifier(Name $type, Scope $scope): ?string
    {
        $start = $type->getStartFilePos();
        if ($start < 0) {
            return null;
        }

        $file = $this->resolveSourceFile($scope);
        if ('' === $file) {
            return null;
        }

        $contents = $this->fileCache[$file] ?? ($this->fileCache[$file] = @\file_get_contents($file) ?: '');
        if ('' === $contents) {
            return null;
        }

        // Skip a leading backslash on `\Foo\Bar` so we read "Foo" next.
        if (isset($contents[$start]) && '\\' === $contents[$start]) {
            ++$start;
        }

        $length = \strspn($contents, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_', $start);
        if (0 === $length) {
            return null;
        }

        return \substr($contents, $start, $length);
    }

    private function resolveSourceFile(Scope $scope): string
    {
        if ($scope->isInTrait()) {
            $traitFile = $scope->getTraitReflection()->getFileName();
            if (null !== $traitFile && '' !== $traitFile) {
                return $traitFile;
            }
        }

        return $scope->getFile();
    }

    private function isAllowedNamespace(string $fqn): bool
    {
        if ($this->codeLayout->isOwn($fqn)) {
            return true;
        }

        foreach (self::ALLOWED_NAMESPACE_PREFIXES as $prefix) {
            if (\str_starts_with($fqn, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function shortName(string $fqn): string
    {
        $pos = \strrpos($fqn, '\\');

        return false === $pos ? $fqn : \substr($fqn, $pos + 1);
    }

    private function expectedPropertyName(string $shortName): string
    {
        // Strip trailing "Interface" suffix for comparison.
        if (\str_ends_with($shortName, 'Interface') && \strlen($shortName) > \strlen('Interface')) {
            $shortName = \substr($shortName, 0, -\strlen('Interface'));
        }

        if ('' === $shortName) {
            return $shortName;
        }

        return \lcfirst($shortName);
    }

    /**
     * True iff $name ends with $expected interpreted as a camelCase segment, i.e.
     * $name has a non-empty prefix followed by ucfirst($expected). This allows
     * role-disambiguated names like `$sourceRepository` when expected is `repository`.
     */
    private function endsWithCamelCase(string $name, string $expected): bool
    {
        if ('' === $expected) {
            return false;
        }

        $suffix = \ucfirst($expected);
        if ($name === $suffix) {
            return false;
        }

        return \str_ends_with($name, $suffix) && \strlen($name) > \strlen($suffix);
    }
}
