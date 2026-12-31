<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\shared\Forum\Service\CountryTagExtractor;
use Codeception\Test\Unit;

final class CountryTagExtractorTest extends Unit
{
    public function testExtractsCountriesAndRussianCases(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['боливия', 'перу'],
            $extractor->extract('Вопросы о Боливии, Перу'),
        );
        $this->assertSame(
            ['бразилия', 'отели'],
            $extractor->extract('Отели в Бразилии'),
        );
        $this->assertSame(
            ['куба', 'транспорт'],
            $extractor->extract('Транспорт на Кубе'),
        );
        $this->assertSame(
            ['костарика', 'панама', 'никарагуа'],
            $extractor->extract('Коста Рика, Панама, Никарагуа форум'),
        );
        $this->assertSame(
            ['сербия', 'севернаямакедония', 'боснияигерцеговина', 'косово'],
            $extractor->extract('СЕРБИЯ МАКЕДОНИЯ БОСНИЯ и ГЕРЦЕГОВИНА, КОСОВО форум'),
        );
    }

    public function testExtractsCountriesFromTheWholeTitle(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['австралия', 'новаязеландия', 'япония'],
            $extractor->extract('АВСТРАЛИЯ форум — путешествия по Новой Зеландии и Японии'),
        );
    }

    public function testNormalisesCountryTagsToSingleWords(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(['севернаямакедония'], $extractor->extract('Северная Македония'));
        $this->assertSame(['костарика'], $extractor->extract('Коста-Рика'));
        $this->assertSame(['шриланка'], $extractor->extract('Шри-Ланка'));
    }

    public function testAppliesPrefixRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['австрия', 'виза'],
            $extractor->extract('Виза в Австрию самостоятельно'),
        );
        $this->assertSame(
            ['австрия', 'какпопасть'],
            $extractor->extract('Как сейчас попасть в Австрию'),
        );
        $this->assertSame(
            ['мексика', 'маршруты', 'локации', 'чтопосмотреть'],
            $extractor->extract('Что посмотреть в Мексике — маршруты путешествий'),
        );
        $this->assertSame(
            ['австрия', 'транспорт', 'аренда'],
            $extractor->extract('Транспорт в Австрии и аренда авто'),
        );
    }

    public function testAppliesWordRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['греция', 'погода'],
            $extractor->extract('Погода в Греции по месяцам — когда лучше ехать'),
        );
        $this->assertSame(
            ['куба', 'безопасность'],
            $extractor->extract('Вопросы безопасности на Кубе. Черный список'),
        );
        $this->assertSame(
            ['вьетнам', 'деньги', 'банки'],
            $extractor->extract('Деньги и банковские карты во Вьетнаме'),
        );
    }

    public function testAppliesAttractionAndSkiRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['испания', 'чтопосмотреть', 'локации'],
            $extractor->extract('Достопримечательности Испании — что посмотреть и куда поехать'),
        );
        $this->assertSame(
            ['австрия', 'горнолыжныекурорты', 'лыжи', 'лыжинеедут', 'упалвсугроб', 'цены'],
            $extractor->extract('Горнолыжные курорты Австрии — где кататься и цены'),
        );
    }

    public function testAppliesPlaceAndThemeRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['таиланд', 'отели', 'жилье', 'аренда'],
            $extractor->extract('Отели и жильё в Таиланде — отзывы, аренда и бронирование'),
        );
        $this->assertSame(
            ['филиппины', 'острова', 'пляжи', 'курорты', 'чтопосмотреть', 'локации'],
            $extractor->extract('Острова Филиппин — лучшие пляжи, курорты и достопримечательности'),
        );
        $this->assertSame(
            ['великобритания', 'маршруты', 'англия', 'шотландия', 'уэльс', 'чтопосмотреть'],
            $extractor->extract('Маршруты по Великобритании — что посмотреть в Англии, Шотландии и Уэльсе'),
        );
        $this->assertSame(
            ['нетворкинг', 'горы'],
            $extractor->extract('Поиск компании попутчиков кататься в горы'),
        );
        $this->assertSame(
            ['китай', 'виза', 'документы', 'безвиз', 'транзит'],
            $extractor->extract('Виза в Китай и транзит через Китай — оформление, документы, безвиз'),
        );
        $this->assertSame(
            ['южнаяамерика', 'виза', 'въезд'],
            $extractor->extract('Визы в Южную Америку и пересечение границ'),
        );
        $this->assertSame(['въезд'], $extractor->extract('Граница'));
        $this->assertSame(['въезд'], $extractor->extract('Пересечение границы'));
        $this->assertSame(['свадьба'], $extractor->extract('Свадьба за границей'));
    }

    public function testDoesNotTagUnknownWords(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame([], $extractor->extract('Маршрутизация туристических потоков'));
        $this->assertSame([], $extractor->extract('Погодите с выводами о поездке'));
    }

    public function testAppliesManualTitleAndIdOverrides(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['снг', 'нетворкинг'],
            $extractor->extract('Поиск попутчиков в путешествие по СНГ'),
        );
        $this->assertSame(
            ['ссылки'],
            $extractor->extract('Полезные ссылки'),
        );
        $this->assertSame(
            ['китай', 'виза', 'транзит', 'въезд', 'документы'],
            $extractor->extract(
                'Виза в Китай и транзит через Китай — оформление, документы, безвиз',
                249,
            ),
        );
    }
}
