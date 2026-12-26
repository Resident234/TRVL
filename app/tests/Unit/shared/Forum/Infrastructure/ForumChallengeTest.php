<?php

declare(strict_types=1);

namespace app\tests\Unit\shared\Forum\Infrastructure;

use app\shared\Forum\Infrastructure\ForumChallenge;
use Codeception\Test\Unit;

final class ForumChallengeTest extends Unit
{
    private const PAGE = 'https://forum.awd.ru/viewforum.php?f=941';

    public function testReadsCookieAndLocationFromTheChallengeScript(): void
    {
        $challenge = ForumChallenge::parse(
            '<html><body><script>document.cookie="BPC=e650a247690659164a4b751347780999";'
            . 'document.location.href="https://forum.awd.ru/viewforum.php?f=941&attempt=1";'
            . '</script></body></html>',
            self::PAGE,
        );

        $this->assertNotNull($challenge);
        $this->assertSame('BPC', $challenge->cookieName);
        $this->assertSame('e650a247690659164a4b751347780999', $challenge->cookieValue);
        $this->assertSame('https://forum.awd.ru/viewforum.php?f=941&attempt=1', $challenge->location);
    }

    public function testResolvesRootRelativeLocationAgainstTheRequest(): void
    {
        $challenge = ForumChallenge::parse(
            '<script>document.cookie="BPC=abc";document.location.href="/viewforum.php?f=941&attempt=1";</script>',
            self::PAGE,
        );

        $this->assertNotNull($challenge);
        $this->assertSame('https://forum.awd.ru/viewforum.php?f=941&attempt=1', $challenge->location);
    }

    public function testResolvesProtocolRelativeLocation(): void
    {
        $challenge = ForumChallenge::parse(
            '<script>document.cookie="BPC=abc";window.location="//forum.awd.ru/viewforum.php?f=941&attempt=1";</script>',
            self::PAGE,
        );

        $this->assertNotNull($challenge);
        $this->assertSame('https://forum.awd.ru/viewforum.php?f=941&attempt=1', $challenge->location);
    }

    public function testKeepsOnlyTheCookiePair(): void
    {
        $challenge = ForumChallenge::parse(
            '<script>document.cookie="BPC=abc; path=/";document.location.href="https://forum.awd.ru/x";</script>',
            self::PAGE,
        );

        $this->assertNotNull($challenge);
        $this->assertSame('BPC', $challenge->cookieName);
        $this->assertSame('abc', $challenge->cookieValue);
    }

    public function testRejectsAnOrdinaryPage(): void
    {
        $this->assertNull(ForumChallenge::parse('<html><body>OK</body></html>', self::PAGE));
    }

    public function testRejectsAnEmptyCookieOrUnsafeLocation(): void
    {
        $this->assertNull(ForumChallenge::parse(
            '<script>document.cookie="BPC=";document.location.href="https://forum.awd.ru/x";</script>',
            self::PAGE,
        ));
        $this->assertNull(ForumChallenge::parse(
            '<script>document.cookie="BPC=abc";document.location.href="javascript:alert(1)";</script>',
            self::PAGE,
        ));
        $this->assertNull(ForumChallenge::parse(
            '<script>document.cookie="BPC=abc";document.location.href="viewforum.php?f=1";</script>',
            self::PAGE,
        ));
    }
}
