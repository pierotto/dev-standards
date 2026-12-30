# Dev standards

One coding standard and one set of architecture rules for layered Symfony applications:

- a PHP CS Fixer configuration
- PHPStan rules for layers, entities, repositories, handlers, the clock, exceptions, templates, text and test code
- helpers for `tests/bootstrap.php`: a lock of the test database and the deprecation settings for ParaTest

## Installation

Requires PHP 8.5.

```bash
composer require --dev pierotto/dev-standards
```

## PHP CS Fixer

`.php-cs-fixer.dist.php` only says which files to check:

```php
<?php

declare(strict_types=1);

use PhpCsFixer\Finder;
use Pierotto\DevStandards\PhpCsFixer\ConfigFactory;

require_once __DIR__ . '/vendor/autoload.php';

return ConfigFactory::create(
    (new Finder())->in([__DIR__ . '/src', __DIR__ . '/tests']),
);
```

The second argument replaces or adds single rules: `ConfigFactory::create($finder, ['strict_param' => false])`.

PhpStorm follows the same rules when its PHP CS Fixer inspection points to this file.

## PHPStan

With `phpstan/extension-installer` the rules are active right after installation. Without it, include `vendor/pierotto/dev-standards/extension.neon`.

Every rule is on. Turn one off by the name in its identifier:

```neon
parameters:
    devStandards:
        rules:
            propertyNameMatchesType: false
```

| Identifier | Forbids |
|---|---|
| `ddd.newEntityOutsideRepository` | `new` of an `#[ORM\Entity]` class outside a `*Repository` or another entity; an `#[ORM\Embeddable]` is a value without an identity and may be created anywhere |
| `ddd.persistInRepositoryCreate` | `persist()` in the `create()` of a repository |
| `ddd.writeMethodsInRepository` | `save`, `delete`, `remove`, `persist` and `flush` declared on a Doctrine repository |
| `ddd.persistFlushInHandler` | `persist()`, `flush()` and `remove()` in an `#[AsMessageHandler]` |
| `ddd.doctrineQueryOutsideRepository` | `createQueryBuilder()`, `getRepository()` and `createQuery()` outside a `*Repository` |
| `ddd.ormColumnType` | a column type written as a string, and mutable date columns |
| `ddd.ormEntityOutsideOrmLayer` | a parameter or return type naming a class from `Infrastructure\Orm\Entity` outside that layer |
| `ddd.ormRepositoryOutsideOrmLayer` | the same for `Infrastructure\Orm\Repository` |
| `ddd.currentTimeOutsideClock` | reading the current time from PHP or the database instead of a `ClockInterface`, including a relative text composed with a variable, such as `new \DateTimeImmutable("-{$hours} hours")` |
| `ddd.foreignClock` | any use of `Carbon\*`, and `Psr\Clock\*` and `Symfony\Component\Clock\*` in Domain and Application, except an interface that extends `Psr\Clock\ClockInterface`; reported once per class and file |
| `ddd.dateArithmeticOutsideClock` | `modify()`, `add()` and `sub()` on a `\DateTimeInterface`, `new \DateInterval`, `\DateInterval::createFromDateString()`, `date_add()`, `date_sub()`, `date_modify()` and `date_interval_create_from_date_string()` |
| `ddd.timezoneOutsideClock` | `setTimezone()` on a `\DateTimeInterface`, `new \DateTimeZone`, `date_default_timezone_set()`, `date_timezone_set()` and `timezone_open()` |
| `ddd.clockInDataObject` | a parameter of a method or a property typed as a `Psr\Clock\ClockInterface` or its descendant in a `Dto`, a `ValueObject`, an `#[ORM\Entity]` and an `#[ORM\Embeddable]` |
| `ddd.genericExceptionInDomain` | creating a generic SPL exception in Domain and Application |
| `ddd.hardcodedUserFacingString` | an HTTP exception whose message does not come from the translator; a `ConstraintViolationListInterface` in its place is allowed |
| `ddd.entityOrServiceInTwigContext` | an entity, a collection or a service in the data of a template, a mail or a PDF, including `render()`, `renderView()`, `renderBlock()` and `renderBlockView()` of a controller extending `AbstractController`; forms and classes from `Dto`, `ValueObject` and `Http\View` are allowed, and so is an array passed to a method of `Psr\Log\LoggerInterface` |
| `ddd.propertyNameMatchesType` | an injected property not named after its type |
| `ddd.inlineFqnUsage` | an inline `\App\…` name instead of `use` |
| `ddd.testLibraryInSource` | any use of PHPUnit, Zenstruck Foundry, Faker, DAMA DoctrineTestBundle and `Symfony\Bundle\FrameworkBundle\Test\*` in the application; factories, stories and test cases belong to `App\Tests`; reported once per class and file |
| `ddd.outerLayerInDomain` | a class from Application or Infrastructure in Domain |
| `ddd.infrastructureInApplication` | a class from Infrastructure in Application, except an `#[AsMessageHandler]` and classes in `Application\Fetcher` and `Application\Mapper` |
| `ddd.flushOutsideUseCase` | `flush()` on a Doctrine `ObjectManager` in any layer outside `Application\UseCase`, `Application\Transaction` and a listener or a subscriber in Infrastructure; `persist()` and `remove()` are allowed, and a message handler is left to `ddd.persistFlushInHandler` |
| `ddd.httpExceptionInDomain` | anything from `Symfony\Component\HttpKernel\Exception` in Domain and Application, except an `#[AsMessageHandler]` |
| `ddd.invokableServiceCall` | calling an object of an own class as a function, `($this->publishOrder)($order)` or `->__invoke()`; give the class a method with a name, `__invoke()` stays for callers outside the application. A closure, an object from a library and `$this` are allowed |
| `ddd.symfonyStringOutsideStrings` | any use of `Symfony\Component\String\*` in any layer, the functions `u()`, `b()` and `s()` and an injected `SluggerInterface` included; use `Strings` of `pierotto/symfony-core`, the only class that is exempt; reported once per class or function and file |

Code in `App\Tests` is not checked. The layer is read from the namespace, both `App\Order\Domain` and `App\Domain\Order` work.

Other settings:

```neon
parameters:
    devStandards:
        # Root namespace of the application, App by default.
        namespace: Acme
        # Classes that have to follow the real clock, such as the expiry of a cookie or a token.
        realClockClasses:
            - Acme\Security\TicketEncoder
```

To adopt the rules in an existing application, put the current violations into a baseline: `vendor/bin/phpstan analyse --generate-baseline`.

### Layers

- The rules about layers check own classes only, code outside the three layers is neither checked nor reported as a dependency.
- `ddd.outerLayerInDomain`, `ddd.infrastructureInApplication` and `ddd.httpExceptionInDomain` report a class once per file, on its import or its first use.
- An import counts even when only a PHPDoc needs it, because the code depends on the type all the same. A full name in a comment, such as `{@see \App\Order\Infrastructure\OrderMailer}`, does not.
- A message handler is recognised by its attribute. A helper class stored next to handlers has no exception.
- The allowed folders include their subfolders and may follow a module, as in `App\Application\Order\UseCase`.
- `wrapInTransaction()` saves the changes too, but `ddd.flushOutsideUseCase` does not check it.
- `ddd.flushOutsideUseCase` recognises a listener or a subscriber by `#[AsDoctrineListener]`, `#[AsEntityListener]` or `#[AsEventListener]` on the class or its method, or by `EventSubscriberInterface` of Symfony or `EventSubscriber` of Doctrine. A name such as `OrderListener` or a tag in the service configuration is not enough.
- In a Doctrine listener, a `flush()` written directly in `onFlush()`, `preFlush()`, `prePersist()`, `preUpdate()`, `preRemove()`, `postPersist()`, `postUpdate()` or `postRemove()` stays reported: they run in the middle of another `flush()`, `persist()` or `remove()`, where Doctrine does not support it. The rule goes by the name of the method, so it does not see `__invoke()`, a helper method called from them or a different name set in the attribute. A Symfony subscriber may use these names for its own events.
- Prefer adding a record to the running save: in `onFlush()` of an `#[AsDoctrineListener]` call `persist()` and `UnitOfWork::computeChangeSet()`, without `flush()`. After changing an entity that is already being saved, call `recomputeSingleEntityChangeSet()` instead, `computeChangeSet()` would drop its other changes. The id of a new entity generated by the database does not exist there yet. A `flush()` in `postFlush()` is allowed, but Doctrine does not call it safe: when the first save replaced a whole many-to-many collection, the second one deletes its rows without an error. The first save is also committed already, unless an outer transaction is open. Use it only when neither matters, with a guard against calling itself again.
- A use case calling another use case is allowed.

### Dates and timezones

`ddd.dateArithmeticOutsideClock` and `ddd.timezoneOutsideClock` apply to all code of the application, in any layer or folder and outside classes too. Only an implementation of a `ClockInterface` is exempt.

- Move a date with the methods of the clock, such as `addDays()` or `subMinutes()`.
- An entity, a `Dto` or a `ValueObject` must not be given a clock, neither in the constructor nor in a method (`ddd.clockInDataObject`): compute the date in the caller and pass it in. A factory or a mapper that needs a clock is a service, move it out of the `Dto` namespace.
- Replace a relative text with a clock method too: `new \DateTimeImmutable("-{$hours} hours")` becomes `$clock->subHours($clock->now(), $hours)`. Parsing a stored value, such as `$date . ' 12:00'`, is allowed.
- Convert a timezone with `toUtc()`, `toTimezone()` or `toDefaultTimezone()` and read a value stored in UTC with `parseUtc()`. The `ClockInterface` of `pierotto/symfony-core` has these methods since 2.1.0; add them to a clock of your own.
- Set the timezone of the application in its configuration, not in code.

`setTime()`, `setDate()`, `setISODate()`, `setTimestamp()` and `diff()` are allowed.

### Text

`ddd.symfonyStringOutsideStrings` needs `Pierotto\SymfonyCore\Domain\Utils\Strings`, which `pierotto/symfony-core` has since 2.4.0. Before upgrading to a version with this rule:

- Require `pierotto/symfony-core` 2.4.0 or newer and replace every direct use of `symfony/string` with `Strings`.
- Check the addresses that are already published. Where the slugger has a locale, pass it to `Strings::slug()` as the second argument, available since `pierotto/symfony-core` 2.13.0. Without it the slugs differ: `&` becomes `and` in English and `ü` becomes `ue` in German.
- To postpone the change, turn the rule off with `symfonyStringOutsideStrings: false`.

### Associations typed by an interface

With `resolve_target_entities`, `phpstan/phpstan-doctrine` reports a "type mapping mismatch" for every association typed by an interface, because Doctrine has already replaced the interface with the entity. The extension ignores this error (`doctrine.associationType`) for a single entity and for a collection, so remove a pattern for it from the `ignoreErrors` or the baseline of the project: PHPStan would report it as unmatched. The interface is recognised by the suffix `Interface`.

A difference in `null`, an entity that does not implement the interface and any other mismatch stay reported. `phpstan/phpstan-doctrine` is optional.

### Strict rules

`phpstan/phpstan-strict-rules` comes with this package and is active in both ways of installation. An application does not need it in its own `composer.json` and must not include its `rules.neon`: PHPStan would stop with "This file is included multiple times". The `level` stays in the configuration of the application.

This package turns three of its rules off. They forbid only a way of writing, mostly used on purpose on a value whose type is known:

| Setting | Would forbid |
|---|---|
| `disallowedShortTernary` | `$a ?: $b` |
| `disallowedEmpty` | `empty($a)` |
| `strictArrayFilter` | `array_filter($a)` without a callback |

The others keep their defaults: non-boolean conditions of `while` and `do-while` and the unary `+` and `-` are checked only with the `bleedingEdge.neon` of PHPStan.

Turn any of the three on by its name, `allRules: true` does not do it:

```neon
parameters:
    strictRules:
        disallowedEmpty: true
```

An application that has used all the strict rules so far loses these three without a warning, so turn them on if you want to keep them. Otherwise remove their entries from `ignoreErrors` and the baseline and their inline `@phpstan-ignore`, PHPStan would report them as unmatched. Take over the remaining new findings with a new baseline.

## Test helpers

Both are called from `tests/bootstrap.php`, after the environment is loaded and before the kernel boots:

```php
use Pierotto\DevStandards\Testing\ParaTestDeprecations;
use Pierotto\DevStandards\Testing\TestDatabaseLock;

(new Dotenv())->bootEnv(\dirname(__DIR__) . '/.env');

TestDatabaseLock::acquire('_test');
ParaTestDeprecations::configure();
```

PHPUnit, ParaTest and `ext-pdo_mysql` are not dependencies of this package, an application that does not call the helpers does not need them.

### Lock of the test database

Two test runs on one database delete each other's data. `TestDatabaseLock::acquire()` makes the second run wait: it prints the database it waits for and fails after an hour, or after `waitSeconds`. MySQL or MariaDB holds the lock (`GET_LOCK()`) until the process ends, even when it is killed.

The name of the database is the one from `DATABASE_URL`, followed by the suffix and `TEST_TOKEN`. It has to be the database the tests really use, so pass the same suffix as in `dbname_suffix` of Doctrine, without `TEST_TOKEN`:

| `dbname_suffix` | Call |
|---|---|
| `_test%env(default::TEST_TOKEN)%` | `acquire('_test')` |
| `_test%env(default::BRANCH)%%env(default::TEST_TOKEN)%` | `acquire('_test' . ($_SERVER['BRANCH'] ?? ''))` |
| none, `DATABASE_URL` names the test database | `acquire()` |

- When the bootstrap adds `TEST_TOKEN` to `DATABASE_URL` itself, call `acquire()` before that.
- The database does not have to exist yet, but the server has to be running, even for tests that do not use it.
- The lock is taken by the bootstrap. A script that drops and creates the database before the tests is not covered.
- Every process of ParaTest locks its own database and the main process the one without a token, so a second parallel run waits as a whole. Each lock keeps one more connection open.
- A child process, such as a test with `#[RunInSeparateProcess]`, does not wait for the run that started it.
- Do not load `tests/bootstrap.php` in the PHPStan loaders (`objectManagerLoader`, `consoleApplicationLoader`). The PHPStan processes would take the lock too, wait for each other and for running tests, and the analysis would need a running database. Let the loader require `vendor/autoload.php` and call `bootEnv()` of Dotenv itself, as above.
- The password never appears in an error. Percent-encode special characters in it.

### Deprecations in ParaTest

ParaTest does not pass `deprecationFilters` and `issueTriggerResolvers` from the configuration of PHPUnit to its workers (checked in 7.31.0, the latest version), so a deprecation hidden in PHPUnit fails a parallel run. `ParaTestDeprecations::configure()` adds them and does nothing outside a worker. It needs ParaTest 7.31 or newer. Remove the call once ParaTest does it itself.
