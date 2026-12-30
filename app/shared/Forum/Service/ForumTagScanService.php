<?php

declare(strict_types=1);

namespace app\shared\Forum\Service;

use app\shared\Forum\Contract\CityTagExtractorInterface;
use app\shared\Forum\Contract\TagRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Log\LoggerInterface;

/**
 * Reads the forum sections the forum parser stored and turns the tags named
 * in each title into tags: the dictionary rules, the title prefixes and the
 * city names the LLM extracts from the title. The pass is idempotent: a
 * second run over the same rows creates neither a tag nor a link twice, and
 * the city extraction of an unchanged title comes from its cache row.
 */
final class ForumTagScanService
{
    public function __construct(
        private readonly TagRepositoryInterface $repository,
        private readonly CountryTagExtractor $extractor,
        private readonly LoggerInterface $logger,
        private readonly ?CityTagExtractorInterface $cityExtractor = null,
        private readonly string $lockCode = 'awd_forum_tags',
    ) {
    }

    /**
     * @param int|null $from lower forum id bound
     * @param int|null $to upper forum id bound
     * @param int|null $limit max number of forum rows in this run
     * @return array{processed: int, tagged: int, untagged: int, tags_created: int, links_created: int, failed: int, city_failed: int}|null null when another pass is already running
     */
    public function run(?int $from = null, ?int $to = null, ?int $limit = null): ?array
    {
        if (!$this->repository->acquireLock($this->lockCode)) {
            $this->logger->warning('Forum tag pass is already running, launch skipped.', ['code' => $this->lockCode]);
            return null;
        }

        try {
            return $this->doRun($from, $to, $limit);
        } finally {
            $this->repository->releaseLock($this->lockCode);
        }
    }

    /**
     * @return array{processed: int, tagged: int, untagged: int, tags_created: int, links_created: int, failed: int, city_failed: int}
     */
    private function doRun(?int $from, ?int $to, ?int $limit): array
    {
        $stats = [
            'processed' => 0,
            'tagged' => 0,
            'untagged' => 0,
            'tags_created' => 0,
            'links_created' => 0,
            'failed' => 0,
            'city_failed' => 0,
        ];
        $cityTags = $this->cityExtractor !== null && $this->cityExtractor->isConfigured()
            ? $this->repository->cityTagsByForum()
            : [];

        foreach ($this->repository->forums($from, $to, $limit) as $forum) {
            $stats['processed']++;
            try {
                $tagNames = $this->extractor->extract($forum['title'], (int) $forum['id']);
                $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
                $tagNames = $this->withCityTags($forum, $tagNames, $cityTags, $now, $stats);
                $written = $this->repository->saveForumTags($forum['id'], $tagNames, $now);
                $tagNames === [] ? $stats['untagged']++ : $stats['tagged']++;
                $stats['tags_created'] += $written['tags_created'];
                $stats['links_created'] += $written['links_created'];
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logger->warning('Forum tag pass skipped a forum.', [
                    'forum_id' => $forum['id'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->logger->info('Forum tag pass finished.', array_merge(['code' => $this->lockCode], $stats));
        return $stats;
    }

    /**
     * Adds the LLM city tags of one forum title: the cached list while the
     * title is unchanged, a fresh model call when the title is new or edited.
     * A failed model call keeps the previous cached cities (if any) and lets
     * the rest of the pass finish with the dictionary and prefix tags.
     *
     * @param array{id: int, title: string} $forum
     * @param string[] $tagNames
     * @param array<int, array{title: string, cities: string[]}> $cityTags
     * @param array{processed: int, tagged: int, untagged: int, tags_created: int, links_created: int, failed: int, city_failed: int} $stats
     * @return string[]
     */
    private function withCityTags(array $forum, array $tagNames, array &$cityTags, string $now, array &$stats): array
    {
        if ($this->cityExtractor === null || !$this->cityExtractor->isConfigured()) {
            return $tagNames;
        }

        $cached = $cityTags[$forum['id']] ?? null;
        if ($cached !== null && $cached['title'] === $forum['title']) {
            $cities = $cached['cities'];
        } else {
            try {
                $cities = $this->cityExtractor->extract($forum['title']);
                $this->repository->saveCityTags($forum['id'], $forum['title'], $cities, $now);
                $cityTags[$forum['id']] = ['title' => $forum['title'], 'cities' => $cities];
            } catch (\Throwable $e) {
                $stats['city_failed']++;
                $this->logger->warning('Forum city tags skipped a forum.', [
                    'forum_id' => $forum['id'],
                    'error' => $e->getMessage(),
                ]);
                $cities = $cached['cities'] ?? [];
            }
        }

        foreach ($cities as $city) {
            if (is_string($city) && $city !== '' && !in_array($city, $tagNames, true)) {
                $tagNames[] = $city;
            }
        }

        return $tagNames;
    }
}
