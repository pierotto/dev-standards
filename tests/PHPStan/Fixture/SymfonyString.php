<?php

declare(strict_types=1);

namespace App\Order\Domain;

use Pierotto\SymfonyCore\Domain\Utils\Strings;
use Symfony\Component\String\Slugger\{AsciiSlugger, SluggerInterface}; // error error
use Symfony\Component\String\UnicodeString; // error
use Symfony\Component\StringTools\Tool;

use function Symfony\Component\String\{b, s}; // error error
use function Symfony\Component\String\u; // error

final class SymfonyString
{
    public function __construct(
        private SluggerInterface $slugger = new AsciiSlugger(),
    ) {
    }

    public function format(string $text, Tool $tool): string
    {
        $this->slugger->slug($text);
        u($text)->lower();
        u($text)->upper();
        b($text);
        s($text);
        new UnicodeString($text);

        return Strings::slug($text);
    }
}

namespace App\Order\Application;

final class FullyQualified
{
    #[\Symfony\Component\String\Attribute] // error
    public function format(\Symfony\Component\String\AbstractString $text): bool // error
    {
        \Symfony\Component\String\u('a'); // error
        \Symfony\Component\String\u('b');
        \symfony\component\string\b('a'); // error
        \Symfony\Component\String\ByteString::fromRandom(); // error
        new \Symfony\Component\String\Slugger\AsciiSlugger(); // error
        \Symfony\Component\StringTools\u('a');
        \Vendor\Symfony\Component\String\u('a');

        return $text instanceof \Symfony\Component\String\CodePointString; // error
    }
}

final class CustomString extends \Symfony\Component\String\UnicodeString // error
{
}

namespace App\Infrastructure\Order;

use Symfony\Component\String as Text; // the usage below is reported

function format(string $text): string
{
    return Text\u($text)->toString(); // error
}

namespace App\Domain\Utils;

use Symfony\Component\String\CodePointString; // error

final class Strings
{
    public static function lower(string $text): string
    {
        return (new CodePointString($text))->lower()->toString();
    }
}

namespace App\Tests\Order;

use function Symfony\Component\String\u;

final class SymfonyStringTest
{
    public function testFormat(): void
    {
        u('a');
    }
}

namespace Vendor;

use Symfony\Component\String\Slugger\SluggerInterface;

final class VendorSlugger
{
    public function __construct(
        private SluggerInterface $slugger,
    ) {
    }
}
