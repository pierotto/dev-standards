<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Twig;

use Brick\Money\Money;
use Brick\Money\RationalMoney;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;
use Pierotto\DevStandards\PHPStan\CodeLayout;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Uid\AbstractUid;

/**
 * Decides which values a Twig template is allowed to receive.
 *
 * A template may only read finished data: scalars, arrays of them, dates, enums, money, uids, forms
 * and the project's own Dto / ValueObject / Http\View classes. An entity or a service reaching a
 * template turns the template into a second, untested read model, lazy Doctrine associations load
 * during rendering, and a mail rendered outside the original request fails on a detached entity.
 */
final class TwigContextTypeAnalyser
{
    private const array ALLOWED_CLASSES = [
        \DateTimeInterface::class,
        \UnitEnum::class,
        Money::class,
        RationalMoney::class,
        AbstractUid::class,
        FormView::class,
        FormInterface::class,
    ];

    private const string MAIL_LAYER = '#\\\\Infrastructure\\\\(?:Notification|Notifier|Mailer|Pdf)\\\\#';

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function isMailLayerClass(string $className): bool
    {
        return 1 === \preg_match(self::MAIL_LAYER, $className);
    }

    /**
     * @return list<string> class names that must not reach a template, empty when the value is fine
     */
    public function findForbiddenClasses(Type $type): array
    {
        $forbidden = [];

        foreach ($this->flattenValueTypes($type) as $valueType) {
            foreach ($valueType->getObjectClassNames() as $className) {
                if (!$this->isAllowed($className)) {
                    $forbidden[] = $className;
                }
            }
        }

        \sort($forbidden);

        return \array_values(\array_unique($forbidden));
    }

    /**
     * Unwraps arrays, the context itself is one, and nested rows are common, down to the leaves.
     *
     * @return list<Type>
     */
    private function flattenValueTypes(Type $type): array
    {
        if ($type instanceof UnionType) {
            $types = [];
            foreach ($type->getTypes() as $innerType) {
                $types = [...$types, ...$this->flattenValueTypes($innerType)];
            }

            return $types;
        }

        if ($type->isArray()->yes()) {
            return $this->flattenValueTypes($type->getIterableValueType());
        }

        return [$type];
    }

    private function isAllowed(string $className): bool
    {
        foreach (self::ALLOWED_CLASSES as $allowedClass) {
            if (\is_a($className, $allowedClass, true)) {
                return true;
            }
        }

        return $this->codeLayout->isOwn($className)
            && ($this->codeLayout->isDataObject($className) || $this->codeLayout->isHttpView($className));
    }
}
