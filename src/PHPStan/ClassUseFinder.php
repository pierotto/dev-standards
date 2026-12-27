<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan;

use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;

/**
 * Finds every name a namespace refers to, each once: on its import, or on its first use when it has none.
 * An import that only shortens other names (`use App\Order;` for `Order\Item`) is not a use of its own.
 */
final readonly class ClassUseFinder
{
    /**
     * @param list<Name> $ignored occurrences that do not count, and neither does the import they come from
     *
     * @return array<string, array{string, int}> name and line by the lowercase name
     */
    public function findFirst(Namespace_ $namespace, array $ignored = []): array
    {
        $names = (new NodeFinder())->findInstanceOf($namespace->stmts, FullyQualified::class);
        $uses = $this->removeNamespaceImports($this->findImports($namespace), $names);
        foreach ($ignored as $name) {
            unset($uses[$name->toLowerString()]);
        }

        foreach ($names as $name) {
            if (!\in_array($name, $ignored, true)) {
                $uses[$name->toLowerString()] ??= [$name->toString(), $name->getStartLine()];
            }
        }

        return $uses;
    }

    /**
     * @param array<string, array{string, int}> $imports
     * @param array<FullyQualified> $names
     *
     * @return array<string, array{string, int}>
     */
    private function removeNamespaceImports(array $imports, array $names): array
    {
        $used = \array_map(static fn (FullyQualified $name): string => $name->toLowerString(), $names);
        $shortened = \array_filter($used, static fn (string $name): bool => !isset($imports[$name]));

        return \array_filter(
            $imports,
            static fn (string $import): bool => \in_array($import, $used, true)
                || !\array_any($shortened, static fn (string $name): bool => \str_starts_with($name, $import . '\\')),
            \ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, array{string, int}>
     */
    private function findImports(Namespace_ $namespace): array
    {
        $imports = [];
        foreach ($namespace->stmts as $statement) {
            if (!$statement instanceof Use_ && !$statement instanceof GroupUse) {
                continue;
            }

            foreach ($statement->uses as $use) {
                $name = $statement instanceof GroupUse
                    ? Name::concat($statement->prefix, $use->name)?->toString() ?? ''
                    : $use->name->toString();
                $imports[\strtolower($name)] ??= [$name, $use->getStartLine()];
            }
        }

        return $imports;
    }
}
