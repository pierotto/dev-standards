<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan;

use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Recognises a Messenger handler by `#[AsMessageHandler]`, never by its name or folder.
 */
final readonly class MessageHandlerDetector
{
    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    /**
     * Symfony accepts the attribute on the class or on the individual handling method, so both
     * are worth looking at.
     */
    public function isMessageHandler(ClassReflection $classReflection): bool
    {
        $nativeReflection = $classReflection->getNativeReflection();

        if ([] !== $nativeReflection->getAttributes(AsMessageHandler::class)) {
            return true;
        }

        foreach ($nativeReflection->getMethods() as $method) {
            if ([] !== $method->getAttributes(AsMessageHandler::class)) {
                return true;
            }
        }

        return false;
    }

    /**
     * An import belongs to a namespace, not to a class, so a rule about imports asks about the whole of it.
     */
    public function containsMessageHandler(Namespace_ $namespace): bool
    {
        foreach ((new NodeFinder())->findInstanceOf($namespace->stmts, ClassLike::class) as $class) {
            // An anonymous class leaves the property uninitialized.
            $name = ($class->namespacedName ?? null)?->toString();
            if (null !== $name
                && $this->reflectionProvider->hasClass($name)
                && $this->isMessageHandler($this->reflectionProvider->getClass($name))
            ) {
                return true;
            }
        }

        return false;
    }
}
