<?php

declare(strict_types=1);

namespace app\shared\Forum\Contract;

/**
 * Extracts city names from a forum section title and returns them as
 * canonical lower-case tag names. The implementation lives in the LLM module
 * and is wired in the console container.
 */
interface CityTagExtractorInterface
{
    public function isConfigured(): bool;

    /**
     * @return string[]
     */
    public function extract(string $title): array;
}
