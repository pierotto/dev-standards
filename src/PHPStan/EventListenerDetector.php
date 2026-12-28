<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\Common\EventSubscriber;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Recognises a listener or a subscriber of Symfony and Doctrine by its attribute or interface, never by
 * its name or folder.
 */
final readonly class EventListenerDetector
{
    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    public function isListener(ClassReflection $classReflection): bool
    {
        return $this->isDoctrineListener($classReflection)
            || $classReflection->implementsInterface(EventSubscriberInterface::class)
            || $this->hasAttribute($classReflection, AsEventListener::class);
    }

    public function isDoctrineListener(ClassReflection $classReflection): bool
    {
        return $classReflection->implementsInterface(EventSubscriber::class)
            || $this->hasAttribute($classReflection, AsDoctrineListener::class, AsEntityListener::class);
    }

    /**
     * Looks at the class and at its methods, Symfony accepts `#[AsEventListener]` on both.
     *
     * @param class-string ...$attributeClasses
     */
    private function hasAttribute(ClassReflection $classReflection, string ...$attributeClasses): bool
    {
        $nativeReflection = $classReflection->getNativeReflection();

        foreach ([$nativeReflection, ...$nativeReflection->getMethods()] as $reflection) {
            foreach ($reflection->getAttributes() as $attribute) {
                foreach ($attributeClasses as $attributeClass) {
                    if ($this->isAttribute($attribute->getName(), $attributeClass)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * A descendant counts too: the listener attributes of Symfony Workflow extend `#[AsEventListener]`.
     */
    private function isAttribute(string $name, string $attributeClass): bool
    {
        return $name === $attributeClass
            || ($this->reflectionProvider->hasClass($name) && $this->reflectionProvider->getClass($name)->is($attributeClass));
    }
}
