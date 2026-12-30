<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\shared\Forum\Service\CountryTagExtractor;
use Codeception\Test\Unit;

final class ForumTitleTagsFileTest extends Unit
{
    public function testExtractorMatchesEveryRowOfTheTagsFile(): void
    {
        $file = dirname(__DIR__, 5) . '/../FORUM_TITLE_TAGS.md';
        $this->assertFileExists($file);
        $extractor = new CountryTagExtractor();
        $checked = 0;
        $failures = [];

        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $trimmed = rtrim($line);
            if (preg_match('/^\|\s*(\d+)\s*\|/', $trimmed, $match) !== 1) {
                continue;
            }
            $id = (int) $match[1];
            $lastPipe = strrpos($trimmed, '|');
            $beforeLast = substr($trimmed, 0, $lastPipe);
            $internalPipe = strrpos($beforeLast, '|');
            $title = trim(substr($trimmed, strlen($match[0]), $internalPipe - strlen($match[0])));
            $cell = trim(substr($trimmed, $internalPipe + 1, $lastPipe - $internalPipe - 1));
            $expected = $cell === '—' || $cell === '-' || $cell === ''
                ? []
                : array_map('trim', explode(',', $cell));

            $actual = $extractor->extract($title, $id);
            sort($expected);
            sort($actual);
            $checked++;
            if ($expected !== $actual) {
                $failures[] = sprintf(
                    '%d | %s | expected: %s | actual: %s',
                    $id,
                    $title,
                    implode(', ', $expected),
                    implode(', ', $actual),
                );
            }
        }

        $this->assertSame(1167, $checked);
        $this->assertSame([], $failures);
    }
}
