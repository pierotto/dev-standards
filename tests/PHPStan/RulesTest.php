<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Error;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Pierotto\DevStandards\PHPStan\Rules\Clock\CurrentTimeOutsideClockRule;
use Pierotto\DevStandards\PHPStan\Rules\Clock\NoClockParameterInDataObjectRule;
use Pierotto\DevStandards\PHPStan\Rules\Clock\NoClockPropertyInDataObjectRule;
use Pierotto\DevStandards\PHPStan\Rules\Clock\NoDateArithmeticOutsideClockRule;
use Pierotto\DevStandards\PHPStan\Rules\Clock\NoForeignClockRule;
use Pierotto\DevStandards\PHPStan\Rules\Clock\NoTimezoneOutsideClockRule;
use Pierotto\DevStandards\PHPStan\Rules\Exception\NoGenericExceptionInDomainRule;
use Pierotto\DevStandards\PHPStan\Rules\Exception\NoHardcodedHttpExceptionMessageRule;
use Pierotto\DevStandards\PHPStan\Rules\Exception\NoHttpExceptionInDomainRule;
use Pierotto\DevStandards\PHPStan\Rules\Layer\NoInfrastructureInApplicationRule;
use Pierotto\DevStandards\PHPStan\Rules\Layer\NoOuterLayerInDomainRule;
use Pierotto\DevStandards\PHPStan\Rules\Naming\NoInlineFqnUsageRule;
use Pierotto\DevStandards\PHPStan\Rules\Naming\PropertyNameMatchesTypeRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\NoDoctrineQueryOutsideRepositoryRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\NoFlushOutsideUseCaseRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\NoNewEntityOutsideRepositoryRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\NoPersistFlushInHandlerRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\NoPersistInRepositoryCreateRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\NoStringOrMutableColumnTypeRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\NoWriteMethodsInRepositoryRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\OrmEntityOutsideOrmLayerRule;
use Pierotto\DevStandards\PHPStan\Rules\Orm\OrmRepositoryOutsideOrmLayerRule;
use Pierotto\DevStandards\PHPStan\Rules\Service\NoInvokableServiceCallRule;
use Pierotto\DevStandards\PHPStan\Rules\Test\NoTestLibraryInSourceRule;
use Pierotto\DevStandards\PHPStan\Rules\Text\NoSymfonyStringOutsideStringsRule;
use Pierotto\DevStandards\PHPStan\Rules\Twig\NoEntityOrServiceInMailPayloadRule;
use Pierotto\DevStandards\PHPStan\Rules\Twig\NoEntityOrServiceInTwigContextRule;

/**
 * A line of a fixture ending with `// error` is reported, once per each `error`, and no other line is.
 *
 * @extends RuleTestCase<Rule<Node>>
 */
final class RulesTest extends RuleTestCase
{
    /** @var class-string<Rule> */
    private string $ruleClass;

    /**
     * @param class-string<Rule> $ruleClass
     */
    #[DataProvider('rules')]
    public function testReportsOnlyMarkedLines(string $ruleClass, string $identifier, string $fixture, string $marker = 'error'): void
    {
        $this->ruleClass = $ruleClass;
        $file = __DIR__ . '/Fixture/' . $fixture . '.php';

        $reported = [];
        foreach ($this->gatherAnalyserErrors([$file]) as $error) {
            self::assertSame('ddd.' . $identifier, $error->getIdentifier());
            $reported[] = $error->getLine();
        }

        \sort($reported);

        self::assertSame(FixtureFile::markedLines($file, $marker), $reported);
    }

    /**
     * @return iterable<string, array{0: class-string<Rule>, 1: string, 2: string, 3?: string}>
     */
    public static function rules(): iterable
    {
        yield 'new entity' => [NoNewEntityOutsideRepositoryRule::class, 'newEntityOutsideRepository', 'NewEntity'];
        yield 'new entity in an entity' => [NoNewEntityOutsideRepositoryRule::class, 'newEntityOutsideRepository', 'Model'];
        yield 'persist in create' => [NoPersistInRepositoryCreateRule::class, 'persistInRepositoryCreate', 'PersistInCreate'];
        yield 'write methods' => [NoWriteMethodsInRepositoryRule::class, 'writeMethodsInRepository', 'WriteMethods'];
        yield 'persist in handler' => [NoPersistFlushInHandlerRule::class, 'persistFlushInHandler', 'PersistInHandler'];
        yield 'doctrine query' => [NoDoctrineQueryOutsideRepositoryRule::class, 'doctrineQueryOutsideRepository', 'DoctrineQuery'];
        yield 'column type' => [NoStringOrMutableColumnTypeRule::class, 'ormColumnType', 'ColumnType'];
        yield 'orm entity' => [OrmEntityOutsideOrmLayerRule::class, 'ormEntityOutsideOrmLayer', 'OrmLayer', 'entity'];
        yield 'orm repository' => [OrmRepositoryOutsideOrmLayerRule::class, 'ormRepositoryOutsideOrmLayer', 'OrmLayer', 'repository'];
        yield 'current time' => [CurrentTimeOutsideClockRule::class, 'currentTimeOutsideClock', 'CurrentTime'];
        yield 'configured real clock' => [CurrentTimeOutsideClockRule::class, 'currentTimeOutsideClock', 'RealClock'];
        yield 'new entity in a test' => [NoNewEntityOutsideRepositoryRule::class, 'newEntityOutsideRepository', 'RealClock'];
        yield 'foreign clock' => [NoForeignClockRule::class, 'foreignClock', 'ForeignClock'];
        yield 'foreign clock in a clock interface' => [NoForeignClockRule::class, 'foreignClock', 'ClockInterface'];
        yield 'date arithmetic' => [NoDateArithmeticOutsideClockRule::class, 'dateArithmeticOutsideClock', 'DateArithmetic'];
        yield 'timezone' => [NoTimezoneOutsideClockRule::class, 'timezoneOutsideClock', 'Timezone'];
        yield 'clock parameter in a data object' => [NoClockParameterInDataObjectRule::class, 'clockInDataObject', 'ClockInDataObject', 'parameter'];
        yield 'clock property in a data object' => [NoClockPropertyInDataObjectRule::class, 'clockInDataObject', 'ClockInDataObject', 'property'];
        yield 'generic exception' => [NoGenericExceptionInDomainRule::class, 'genericExceptionInDomain', 'GenericException'];
        yield 'http exception' => [NoHardcodedHttpExceptionMessageRule::class, 'hardcodedUserFacingString', 'HttpException'];
        yield 'twig context' => [NoEntityOrServiceInTwigContextRule::class, 'entityOrServiceInTwigContext', 'TwigContext'];
        yield 'mail payload' => [NoEntityOrServiceInMailPayloadRule::class, 'entityOrServiceInTwigContext', 'MailPayload'];
        yield 'property name' => [PropertyNameMatchesTypeRule::class, 'propertyNameMatchesType', 'PropertyName'];
        yield 'inline fqn' => [NoInlineFqnUsageRule::class, 'inlineFqnUsage', 'InlineFqn'];
        yield 'test library' => [NoTestLibraryInSourceRule::class, 'testLibraryInSource', 'TestLibrary'];
        yield 'outer layer in domain' => [NoOuterLayerInDomainRule::class, 'outerLayerInDomain', 'DomainLayer'];
        yield 'infrastructure in application' => [NoInfrastructureInApplicationRule::class, 'infrastructureInApplication', 'ApplicationLayer'];
        yield 'flush outside a use case' => [NoFlushOutsideUseCaseRule::class, 'flushOutsideUseCase', 'Flush'];
        yield 'http exception in domain and application' => [NoHttpExceptionInDomainRule::class, 'httpExceptionInDomain', 'HttpExceptionLayer'];
        yield 'invokable service' => [NoInvokableServiceCallRule::class, 'invokableServiceCall', 'InvokableService'];
        yield 'symfony string' => [NoSymfonyStringOutsideStringsRule::class, 'symfonyStringOutsideStrings', 'SymfonyString'];
        yield 'new entity in test code' => [NoNewEntityOutsideRepositoryRule::class, 'newEntityOutsideRepository', 'TestCode'];
        yield 'persist in create in test code' => [NoPersistInRepositoryCreateRule::class, 'persistInRepositoryCreate', 'TestCode'];
        yield 'write methods in test code' => [NoWriteMethodsInRepositoryRule::class, 'writeMethodsInRepository', 'TestCode'];
        yield 'persist in handler in test code' => [NoPersistFlushInHandlerRule::class, 'persistFlushInHandler', 'TestCode'];
        yield 'column type in test code' => [NoStringOrMutableColumnTypeRule::class, 'ormColumnType', 'TestCode'];
        yield 'orm entity in test code' => [OrmEntityOutsideOrmLayerRule::class, 'ormEntityOutsideOrmLayer', 'TestCode'];
        yield 'orm repository in test code' => [OrmRepositoryOutsideOrmLayerRule::class, 'ormRepositoryOutsideOrmLayer', 'TestCode'];
        yield 'current time in test code' => [CurrentTimeOutsideClockRule::class, 'currentTimeOutsideClock', 'TestCode'];
        yield 'twig context in test code' => [NoEntityOrServiceInTwigContextRule::class, 'entityOrServiceInTwigContext', 'TestCode'];
        yield 'mail payload in test code' => [NoEntityOrServiceInMailPayloadRule::class, 'entityOrServiceInTwigContext', 'TestCode'];
    }

    /**
     * The fixture has a `flush()` in a handler, which NoPersistFlushInHandlerRule reports, and one in a class
     * that is a handler only by its name.
     */
    public function testLeavesFlushInHandlerToItsOwnRule(): void
    {
        $this->ruleClass = NoFlushOutsideUseCaseRule::class;
        $file = __DIR__ . '/Fixture/PersistInHandler.php';

        $lines = \array_map(static fn (Error $error): ?int => $error->getLine(), $this->gatherAnalyserErrors([$file]));

        self::assertSame(FixtureFile::markedLines($file, 'outside'), $lines);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../extension.neon', __DIR__ . '/test.neon'];
    }

    protected function getRule(): Rule
    {
        return self::getContainer()->getByType($this->ruleClass);
    }
}
