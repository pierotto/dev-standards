<?php

declare(strict_types=1);

namespace Pierotto\SymfonyCore\Domain\Utils;

use Symfony\Component\String\CodePointString;

final class Strings
{
    public static function lower(string $text): string
    {
        return (new CodePointString($text))->lower()->toString();
    }
}

namespace Pierotto\SymfonyCore\Domain\Clock;

use Symfony\Component\String\CodePointString; // error

final class ClockName
{
    public function format(CodePointString $name): string
    {
        return $name->toString();
    }
}
