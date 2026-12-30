<?php

declare(strict_types=1);

namespace app\shared\Llm\Service;

use app\shared\Forum\Contract\CityTagExtractorInterface;
use app\shared\Llm\Contract\LlmClientInterface;
use app\shared\Llm\Infrastructure\LlmRequestException;
use app\shared\Settings\Service\PublicationSettingsService;

/**
 * Asks the LLM for the city names mentioned in a forum section title. The
 * answer is a small JSON object; the names are normalized into the lower-case
 * tag form the rest of the tag pass stores.
 */
final class LlmCityTagExtractor implements CityTagExtractorInterface
{
    private const INSTRUCTION = <<<'TEXT'
        Ты извлекаешь названия городов из заголовка раздела форума о путешествиях.
        Верни строго один JSON-объект без пояснений вокруг него и без markdown-ограждения:
        {"cities":["Вена","Зальцбург"]}
        Перечисли только города, которые прямо названы в заголовке. Не придумывай города,
        которых нет в тексте. Не включай страны, регионы, области, острова, курорты и другие
        места, если это не город. Название города верни в именительном падеже; если город
        назван по-русски, оставь русское название, иначе — как в заголовке.
        Если городов нет, верни {"cities":[]}.
        TEXT;

    private const MAX_CITIES = 10;

    public function __construct(
        private readonly LlmClientInterface $client,
        private readonly PublicationSettingsService $settings,
    ) {
    }

    public function isConfigured(): bool
    {
        return trim((string) $this->settings->value('llmBaseUrl')) !== ''
            && trim((string) $this->settings->value('llmApiKey')) !== '';
    }

    public function extract(string $title): array
    {
        $title = trim($title);
        if ($title === '') {
            return [];
        }

        $reply = $this->client->chat([
            ['role' => 'system', 'content' => self::INSTRUCTION],
            ['role' => 'user', 'content' => $title],
        ], $this->settings->intValue('llmTimeoutSeconds'));

        return $this->parse($reply->text);
    }

    /**
     * @return string[]
     */
    private function parse(string $text): array
    {
        $payload = $this->jsonPayload($text);
        if ($payload === null || !isset($payload['cities']) || !is_array($payload['cities'])) {
            throw new LlmRequestException('Ответ LLM о городах не разбирается.');
        }

        $tags = [];
        foreach ($payload['cities'] as $city) {
            if (!is_string($city)) {
                continue;
            }
            foreach (preg_split('/\s*[,;]\s*/u', $city) ?: [] as $part) {
                $normalized = $this->normalize($part);
                if ($normalized !== '') {
                    $tags[$normalized] = true;
                }
                if (count($tags) >= self::MAX_CITIES) {
                    return array_keys($tags);
                }
            }
        }

        return array_keys($tags);
    }

    /**
     * @return array<mixed>|null
     */
    private function jsonPayload(string $text): ?array
    {
        $text = trim($text);
        $text = (string) preg_replace('/^```(?:json)?\s*|\s*```$/iu', '', $text);
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end < $start) {
            return null;
        }
        $decoded = json_decode(substr($text, $start, $end - $start + 1), true);

        return is_array($decoded) ? $decoded : null;
    }

    private function normalize(string $city): string
    {
        $city = trim($city, " \t\n\r\0\x0B\"'«».,;:!?()[]{}");
        $city = mb_strtolower($city, 'UTF-8');
        $city = str_replace('ё', 'е', $city);
        $city = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $city));
        if ($city === '' || mb_strlen($city) < 2 || mb_strlen($city) > 100) {
            return '';
        }
        if (preg_match('/^[\p{L}\p{N}][\p{L}\p{N} \-]*$/u', $city) !== 1) {
            return '';
        }

        return $city;
    }
}
