# Dev standards

One coding standard and one set of architecture rules for layered Symfony applications:

- a PHP CS Fixer configuration
- PHPStan rules for entities, repositories, handlers, the clock, exceptions and templates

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
| `ddd.currentTimeOutsideClock` | reading the current time from PHP or the database instead of a `ClockInterface` |
| `ddd.foreignClock` | any use of `Carbon\*`, and `Psr\Clock\*` and `Symfony\Component\Clock\*` in Domain and Application, except an interface that extends `Psr\Clock\ClockInterface`; reported once per class and file |
| `ddd.dateArithmeticOutsideClock` | `modify()`, `add()` and `sub()` on a `\DateTimeInterface`, `new \DateInterval`, `\DateInterval::createFromDateString()`, `date_add()`, `date_sub()`, `date_modify()` and `date_interval_create_from_date_string()` |
| `ddd.timezoneOutsideClock` | `setTimezone()` on a `\DateTimeInterface`, `new \DateTimeZone`, `date_default_timezone_set()`, `date_timezone_set()` and `timezone_open()` |
| `ddd.genericExceptionInDomain` | creating a generic SPL exception in Domain and Application |
| `ddd.hardcodedUserFacingString` | an HTTP exception whose message does not come from the translator; a `ConstraintViolationListInterface` in its place is allowed |
| `ddd.entityOrServiceInTwigContext` | an entity, a collection or a service in the data of a template, a mail or a PDF, including `render()`, `renderView()`, `renderBlock()` and `renderBlockView()` of a controller extending `AbstractController`; forms and classes from `Dto`, `ValueObject` and `Http\View` are allowed |
| `ddd.propertyNameMatchesType` | an injected property not named after its type |
| `ddd.inlineFqnUsage` | an inline `\App\…` name instead of `use` |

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

### Dates and timezones

`ddd.dateArithmeticOutsideClock` and `ddd.timezoneOutsideClock` apply to all code of the application, in any layer or folder and outside classes too. Only an implementation of a `ClockInterface` is exempt.

- Move a date with the methods of the clock, such as `addDays()` or `subMinutes()`.
- An entity, a `Dto` or a `ValueObject` cannot be given a clock: compute the date in the caller and pass it in.
- Convert a timezone with `toUtc()`, `toTimezone()` or `toDefaultTimezone()` and read a value stored in UTC with `parseUtc()`. The `ClockInterface` of `pierotto/symfony-core` has these methods since 2.1.0; add them to a clock of your own.
- Set the timezone of the application in its configuration, not in code.

`setTime()`, `setDate()`, `setISODate()`, `setTimestamp()` and `diff()` are allowed.
