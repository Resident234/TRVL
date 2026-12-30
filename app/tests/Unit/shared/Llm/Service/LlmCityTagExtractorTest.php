<?php

declare(strict_types=1);

namespace app\tests\Unit\shared\Llm\Service;

use app\shared\Llm\Infrastructure\LlmRequestException;
use app\shared\Llm\Service\LlmCityTagExtractor;
use app\shared\Settings\Service\PublicationSettingsService;
use app\tests\Unit\shared\Settings\Service\InMemorySettingsRepository;
use app\tests\Unit\shared\Settings\Service\ListedStylesStub;
use Codeception\Test\Unit;

final class LlmCityTagExtractorTest extends Unit
{
    private function settings(array $values = []): PublicationSettingsService
    {
        return new PublicationSettingsService(
            new InMemorySettingsRepository($values),
            new ListedStylesStub(),
        );
    }

    public function testExtractsAndNormalizesCities(): void
    {
        $stub = new LlmClientStub(['{"cities":["Вена","Зальцбург"]}']);
        $extractor = new LlmCityTagExtractor(
            $stub,
            $this->settings(['llmApiKey' => 'test-key', 'llmTimeoutSeconds' => '180']),
        );

        $tags = $extractor->extract('Отзывы об Австрии — путешествия, Вена, Зальцбург, Тироль');

        $this->assertSame(['вена', 'зальцбург'], $tags);
        $this->assertSame('user', $stub->seen[0][1]['role']);
        $this->assertSame(
            'Отзывы об Австрии — путешествия, Вена, Зальцбург, Тироль',
            $stub->seen[0][1]['content'],
        );
        $this->assertStringContainsString('городов', $stub->seen[0][0]['content']);
        $this->assertSame([180], $stub->timeouts);
    }

    public function testAcceptsFencedJsonAndDeduplicates(): void
    {
        $stub = new LlmClientStub([
            "```json\n{\"cities\":[\" Вена \",\"ВЕНА\",\"Санкт-Петербург\",\"Ёлкино\",\"Вена, Зальцбург\"]}\n```",
        ]);
        $extractor = new LlmCityTagExtractor($stub, $this->settings(['llmApiKey' => 'test-key']));

        $this->assertSame(
            ['вена', 'санкт-петербург', 'елкино', 'зальцбург'],
            $extractor->extract('Города: Вена, Санкт-Петербург, Ёлкино, Зальцбург'),
        );
    }

    public function testIgnoresInvalidCityEntries(): void
    {
        $stub = new LlmClientStub(['{"cities":["Вена",123,"","!!!","Санкт-Петербург"]}']);
        $extractor = new LlmCityTagExtractor($stub, $this->settings(['llmApiKey' => 'test-key']));

        $this->assertSame(['вена', 'санкт-петербург'], $extractor->extract('Вена, Санкт-Петербург'));
    }

    public function testEmptyCitiesAnswerReturnsNoTags(): void
    {
        $stub = new LlmClientStub(['{"cities":[]}']);
        $extractor = new LlmCityTagExtractor($stub, $this->settings(['llmApiKey' => 'test-key']));

        $this->assertSame([], $extractor->extract('ИСПАНИЯ форум — отдых и пляжи'));
    }

    public function testUnparseableAnswerThrows(): void
    {
        $stub = new LlmClientStub(['Не JSON, а просто текст']);
        $extractor = new LlmCityTagExtractor($stub, $this->settings(['llmApiKey' => 'test-key']));

        $this->expectException(LlmRequestException::class);
        $this->expectExceptionMessage('не разбирается');
        $extractor->extract('Вена');
    }

    public function testConfiguredRequiresBaseUrlAndKey(): void
    {
        $stub = new LlmClientStub([]);

        $this->assertFalse(
            (new LlmCityTagExtractor($stub, $this->settings()))->isConfigured(),
        );
        $this->assertTrue(
            (new LlmCityTagExtractor($stub, $this->settings(['llmApiKey' => 'test-key'])))->isConfigured(),
        );
    }
}
