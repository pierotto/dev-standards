<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\PHPStan;

final readonly class FixtureFile
{
    /**
     * @return list<int> a line once per each occurrence of the marker in its comment
     */
    public static function markedLines(string $file, string $marker): array
    {
        $lines = [];
        foreach (\file($file) ?: [] as $index => $line) {
            if (1 !== \preg_match('#// (.+)$#', $line, $comment)) {
                continue;
            }

            $count = \preg_match_all('#\b' . $marker . '\b#', $comment[1]);
            for ($i = 0; $i < $count; ++$i) {
                $lines[] = $index + 1;
            }
        }

        return $lines;
    }
}
