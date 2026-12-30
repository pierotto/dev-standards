<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Testing;

use ParaTest\WrapperRunner\ApplicationForWrapperWorker;
use PHPUnit\Runner\DeprecationFilter;
use PHPUnit\Runner\ErrorHandler;
use PHPUnit\Runner\IssueTriggerResolver\Resolver;
use PHPUnit\TextUI\Configuration\Registry;

/**
 * Gives the workers of ParaTest the `deprecationFilters` and `issueTriggerResolvers` of the PHPUnit
 * configuration, which ParaTest 7.31 leaves out. Does nothing outside a worker.
 */
final class ParaTestDeprecations
{
    public static function configure(): void
    {
        // PARATEST is set in the child processes of a worker too. PHPUnit configures those itself, and
        // creating the error handler this early would make it lose the deprecations of the test.
        if (!\class_exists(ApplicationForWrapperWorker::class, false)) {
            return;
        }

        $source = Registry::get()->source();
        $errorHandler = ErrorHandler::instance();

        // The last added resolver is asked first.
        foreach (\array_reverse($source->issueTriggerResolvers()) as $className) {
            $errorHandler->addIssueTriggerResolver(self::create($className, Resolver::class));
        }

        foreach ($source->deprecationFilters() as $className) {
            $errorHandler->addDeprecationFilter(self::create($className, DeprecationFilter::class));
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $interface
     *
     * @return T
     */
    private static function create(string $className, string $interface): object
    {
        if (!\is_subclass_of($className, $interface)) {
            throw new \LogicException(\sprintf('%s from the PHPUnit configuration does not exist or does not implement %s.', $className, $interface));
        }

        return new $className();
    }
}
