<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;

final readonly class ArgumentFinder
{
    /**
     * The name wins over the position: the caller may know the position only approximately,
     * a class can have a constructor of its own.
     *
     * @param array<Node> $arguments
     */
    public static function find(array $arguments, int $position, string $name): ?Expr
    {
        $positional = null;
        foreach ($arguments as $index => $argument) {
            if (!$argument instanceof Arg) {
                continue;
            }

            if ($argument->name?->toString() === $name) {
                return $argument->value;
            }

            if (null === $argument->name && $index === $position) {
                $positional = $argument->value;
            }
        }

        return $positional;
    }
}
