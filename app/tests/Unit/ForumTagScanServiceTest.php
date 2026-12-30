<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\shared\Forum\Contract\CityTagExtractorInterface;
use app\shared\Forum\Contract\TagRepositoryInterface;
use app\shared\Forum\Service\CountryTagExtractor;
use app\shared\Forum\Service\ForumTagScanService;
use Codeception\Test\Unit;
use Psr\Log\NullLogger;

final class ForumTagScanServiceTest extends Unit
{
    private TagRepositoryInterface&\PHPUnit\Framework\MockObject\MockObject $_repository;

    protected function _before(): void
    {
        $this->_repository = $this->createMock(TagRepositoryInterface::class);
    }

    private function createService(?CityTagExtractorInterface $cityExtractor = null): ForumTagScanService
    {
        return new ForumTagScanService(
            $this->_repository,
            new CountryTagExtractor(),
            new NullLogger(),
            $cityExtractor,
        );
    }

    private function cityExtractor(
        array $citiesByTitle = [],
        bool $configured = true,
        ?\Throwable $error = null,
    ): CityTagExtractorInterface {
        return new class ($citiesByTitle, $configured, $error) implements CityTagExtractorInterface {
            /** @var string[] */
            public array $calledWith = [];

            /**
             * @param array<string, string[]> $citiesByTitle
             */
            public function __construct(
                private readonly array $citiesByTitle,
                private readonly bool $configured,
                private readonly ?\Throwable $error,
            ) {
            }

            public function isConfigured(): bool
            {
                return $this->configured;
            }

            public function extract(string $title): array
            {
                $this->calledWith[] = $title;
                if ($this->error !== null) {
                    throw $this->error;
                }

                return $this->citiesByTitle[$title] ?? [];
            }
        };
    }

    public function testRunTagsForumsAndCountsUntaggedOnes(): void
    {
        $this->_repository->method('acquireLock')->willReturn(true);
        $this->_repository->method('forums')->willReturn([
            ['id' => 158, 'title' => 'ИСПАНИЯ форум — отдых, путешествия, города и пляжи Испании'],
            ['id' => 826, 'title' => 'ЕВРОПА форум'],
        ]);
        $calls = [];
        $this->_repository->expects($this->exactly(2))->method('saveForumTags')->willReturnCallback(
            static function (int $forumId, array $tagNames, string $now) use (&$calls): array {
                $calls[] = [$forumId, $tagNames];
                return $forumId === 158
                    ? ['tags_created' => 1, 'links_created' => 1]
                    : ['tags_created' => 0, 'links_created' => 0];
            },
        );

        $stats = $this->createService()->run();

        $this->assertSame(
            [[158, ['испания', 'пляжи', 'города']], [826, ['европа']]],
            $calls,
        );
        $this->assertSame(2, $stats['processed']);
        $this->assertSame(2, $stats['tagged']);
        $this->assertSame(0, $stats['untagged']);
        $this->assertSame(1, $stats['tags_created']);
        $this->assertSame(1, $stats['links_created']);
        $this->assertSame(0, $stats['failed']);
    }

    public function testRunPassesRangeAndLimitToRepository(): void
    {
        $this->_repository->method('acquireLock')->willReturn(true);
        $this->_repository->expects($this->once())
            ->method('forums')
            ->with(150, 160, 5)
            ->willReturn([]);

        $stats = $this->createService()->run(150, 160, 5);

        $this->assertSame(0, $stats['processed']);
    }

    public function testRunContinuesAfterAForumFailure(): void
    {
        $this->_repository->method('acquireLock')->willReturn(true);
        $this->_repository->method('forums')->willReturn([
            ['id' => 158, 'title' => 'ИСПАНИЯ форум'],
            ['id' => 159, 'title' => 'ИТАЛИЯ форум'],
        ]);
        $this->_repository->method('saveForumTags')->willReturnCallback(
            static function (int $forumId): array {
                if ($forumId === 158) {
                    throw new \RuntimeException('database error');
                }
                return ['tags_created' => 1, 'links_created' => 1];
            },
        );

        $stats = $this->createService()->run();

        $this->assertSame(2, $stats['processed']);
        $this->assertSame(1, $stats['tagged']);
        $this->assertSame(0, $stats['untagged']);
        $this->assertSame(1, $stats['failed']);
        $this->assertSame(1, $stats['tags_created']);
    }

    public function testRunSkipsWhenLockIsHeld(): void
    {
        $this->_repository->method('acquireLock')->willReturn(false);
        $this->_repository->expects($this->never())->method('forums');
        $this->_repository->expects($this->never())->method('releaseLock');

        $this->assertNull($this->createService()->run());
    }

    public function testRunUsesCachedCityTagsWithoutAskingLlm(): void
    {
        $title = 'Отзывы об Австрии — путешествия, Вена, Зальцбург, Тироль';
        $this->_repository->method('acquireLock')->willReturn(true);
        $this->_repository->method('forums')->willReturn([['id' => 944, 'title' => $title]]);
        $this->_repository->method('cityTagsByForum')->willReturn([
            944 => ['title' => $title, 'cities' => ['вена', 'зальцбург']],
        ]);
        $this->_repository->expects($this->never())->method('saveCityTags');
        $calls = [];
        $this->_repository->expects($this->once())->method('saveForumTags')->willReturnCallback(
            static function (int $forumId, array $tagNames, string $now) use (&$calls): array {
                $calls[] = [$forumId, $tagNames];
                return ['tags_created' => 2, 'links_created' => 2];
            },
        );
        $extractor = $this->cityExtractor();

        $stats = $this->createService($extractor)->run();

        $this->assertSame([[944, ['австрия', 'тироль', 'вена', 'зальцбург']]], $calls);
        $this->assertSame([], $extractor->calledWith);
        $this->assertSame(1, $stats['tagged']);
        $this->assertSame(2, $stats['links_created']);
        $this->assertSame(0, $stats['city_failed']);
    }

    public function testRunAsksLlmForNewTitleAndSavesCityTagsCache(): void
    {
        $title = 'Отзывы об Австрии — путешествия, Вена, Зальцбург, Тироль';
        $this->_repository->method('acquireLock')->willReturn(true);
        $this->_repository->method('forums')->willReturn([['id' => 944, 'title' => $title]]);
        $this->_repository->method('cityTagsByForum')->willReturn([
            944 => ['title' => 'Старый заголовок', 'cities' => ['старый город']],
        ]);
        $saved = null;
        $this->_repository->expects($this->once())->method('saveCityTags')->willReturnCallback(
            static function (int $forumId, string $sourceTitle, array $cities, string $now) use (&$saved): void {
                $saved = [$forumId, $sourceTitle, $cities];
            },
        );
        $this->_repository->expects($this->once())->method('saveForumTags')->willReturnCallback(
            static function (int $forumId, array $tagNames): array {
                return ['tags_created' => 0, 'links_created' => count($tagNames)];
            },
        );
        $extractor = $this->cityExtractor([$title => ['вена', 'зальцбург']]);

        $stats = $this->createService($extractor)->run();

        $this->assertSame([$title], $extractor->calledWith);
        $this->assertSame([944, $title, ['вена', 'зальцбург']], $saved);
        $this->assertSame(0, $stats['city_failed']);
        $this->assertSame(4, $stats['links_created']);
    }

    public function testRunKeepsOldCityTagsWhenLlmFails(): void
    {
        $title = 'Отзывы об Австрии — путешествия, Вена, Зальцбург, Тироль';
        $this->_repository->method('acquireLock')->willReturn(true);
        $this->_repository->method('forums')->willReturn([['id' => 944, 'title' => $title]]);
        $this->_repository->method('cityTagsByForum')->willReturn([
            944 => ['title' => 'Старый заголовок', 'cities' => ['вена']],
        ]);
        $this->_repository->expects($this->never())->method('saveCityTags');
        $calls = [];
        $this->_repository->expects($this->once())->method('saveForumTags')->willReturnCallback(
            static function (int $forumId, array $tagNames) use (&$calls): array {
                $calls[] = [$forumId, $tagNames];
                return ['tags_created' => 0, 'links_created' => 1];
            },
        );
        $extractor = $this->cityExtractor([], true, new \RuntimeException('LLM не ответил'));

        $stats = $this->createService($extractor)->run();

        $this->assertSame([[944, ['австрия', 'тироль', 'вена', 'зальцбург']]], $calls);
        $this->assertSame(1, $stats['city_failed']);
        $this->assertSame(0, $stats['failed']);
    }
}
