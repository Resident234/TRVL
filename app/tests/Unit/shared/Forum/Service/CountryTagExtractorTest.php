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
            ['австрия', 'виза', 'въезд', 'маршруты'],
            $extractor->extract('Виза в Австрию самостоятельно'),
        );
        $this->assertSame(
            ['франция', 'виза', 'въезд', 'маршруты'],
            $extractor->extract('Виза во Францию самостоятельно'),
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
            ['австрия', 'транспорт', 'арендаавто'],
            $extractor->extract('Транспорт в Австрии и аренда авто'),
        );
        $this->assertSame(
            ['арендаавто', 'авто'],
            $extractor->extract('Прокат автомобиля'),
        );
    }

    public function testAppliesRentalRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['арендаавто', 'авто'],
            $extractor->extract('Аренда автомобиля'),
        );
        $this->assertSame(
            ['аренда', 'жилье'],
            $extractor->extract('Аренда квартир'),
        );
        $this->assertSame(
            ['таиланд', 'отели', 'жилье', 'аренда'],
            $extractor->extract('Отели и жильё в Таиланде — отзывы, аренда и бронирование'),
        );
        $this->assertSame(
            ['отели', 'арендаавто'],
            $extractor->extract('Отели и аренда авто'),
        );
        $this->assertSame(
            ['монголия', 'транспорт', 'арендаавто', 'какпопасть', 'въезд', 'авто'],
            $extractor->extract('Транспорт в Монголии: дороги, граница и аренда автомобиля'),
        );
    }

    public function testAppliesBorderRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(['какпопасть', 'въезд'], $extractor->extract('Граница'));
        $this->assertSame(['какпопасть', 'въезд'], $extractor->extract('Пересечение границы'));
        $this->assertSame(
            ['южнаяамерика', 'виза', 'какпопасть', 'въезд'],
            $extractor->extract('Визы в Южную Америку и пересечение границ'),
        );
        $this->assertSame(['свадьба'], $extractor->extract('Свадьба за границей'));
        $this->assertSame(
            ['животные', 'границы', 'какпопасть', 'въезд'],
            $extractor->extract('Выезд за границу с домашними животными'),
        );
    }

    public function testAppliesVaccinationRulesWithoutHealthTag(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(['прививки', 'медицина'], $extractor->extract('Прививки'));
        $this->assertSame([], $extractor->extract('Здоровье'));
        $this->assertSame(
            ['таиланд', 'медицина'],
            $extractor->extract('Медицина и здоровье в Таиланде — госпитали, врачи, аптеки'),
        );
    }

    public function testRemovesManualOverridesForObshchieVoprosy(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(['албания'], $extractor->extract('Албания — общие вопросы о путешествиях'));
        $this->assertSame(
            ['вьетнам', 'маршруты'],
            $extractor->extract('Вьетнам самостоятельно — подготовка и общие вопросы'),
        );
        $this->assertSame(
            ['камбоджа'],
            $extractor->extract('Камбоджа — общие вопросы о путешествиях и отдыхе'),
        );
        $this->assertSame(
            ['индия', 'какпопасть'],
            $extractor->extract('Общие вопросы об Индии — как поехать и что нужно знать'),
        );
        $this->assertSame(['тайвань'], $extractor->extract('Тайвань общие вопросы'));
    }

    public function testAssignsSafetyOnlyBySafetyWord(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['таиланд', 'события', 'новости'],
            $extractor->extract('События, происшествия в Таиланде'),
        );
        $this->assertSame(['безопасность'], $extractor->extract('Безопасность'));
        $this->assertSame(['безопасность'], $extractor->extract('Вопросы безопасности'));
    }

    public function testAppliesPddAndCarRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(['пдд'], $extractor->extract('ПДД'));
        $this->assertSame(['авто'], $extractor->extract('Автомобиль'));
        $this->assertSame(['авто'], $extractor->extract('Автомобиля'));
        $this->assertSame(['авто'], $extractor->extract('Автомобилю'));
        $this->assertSame(['авто'], $extractor->extract('Автомобилем'));
        $this->assertSame(['авто'], $extractor->extract('Автомобиле'));
        $this->assertSame(['авто'], $extractor->extract('Автомобили'));
        $this->assertSame(['авто'], $extractor->extract('Автомобилей'));
        $this->assertSame(['авто'], $extractor->extract('Автомобилям'));
        $this->assertSame(['авто'], $extractor->extract('Автомобилями'));
        $this->assertSame(['авто'], $extractor->extract('Автомобилях'));
        $this->assertSame(
            ['страховка', 'дтп', 'пдд', 'авто'],
            $extractor->extract('Страховка автомобиля (зеленая карта). ПДД и ДТП за границей.'),
        );
    }

    public function testAppliesWhatToSeeAndAdviceRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(['чтопосмотреть', 'локации'], $extractor->extract('Что посмотреть'));
        $this->assertSame(
            ['маршруты', 'чтопосмотреть', 'локации'],
            $extractor->extract('Маршруты, что посмотреть'),
        );
        $this->assertSame(['лайфхаки'], $extractor->extract('Советы'));
        $this->assertSame(['лайфхаки'], $extractor->extract('Советов'));
        $this->assertSame(['лайфхаки'], $extractor->extract('Совет'));
        $this->assertSame(['лайфхаки'], $extractor->extract('Советами'));
        $this->assertSame(['лайфхаки'], $extractor->extract('Полезные советы туристам'));
    }

    public function testRemovesManualOverridesCoveredByWhatToSeeAndAdviceRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(
            ['вьетнам', 'безопасность', 'лайфхаки'],
            $extractor->extract('Безопасность во Вьетнаме — мошенничество, кражи и советы туристам'),
        );
        $this->assertSame(
            ['карибскиеострова', 'острова', 'лайфхаки'],
            $extractor->extract('КАРИБСКИЕ ОСТРОВА форум — путешествия, отдых и советы туристов'),
        );
        $this->assertSame(
            ['мальдивы', 'отели', 'острова', 'лайфхаки'],
            $extractor->extract('МАЛЬДИВЫ форум — отдых, острова, отели и советы туристов'),
        );
        $this->assertSame(
            ['словения', 'маршруты', 'чтопосмотреть', 'локации'],
            $extractor->extract('Маршруты по Словении. Что посмотреть в Словении'),
        );
        $this->assertSame(
            ['мексика', 'курорты', 'лайфхаки'],
            $extractor->extract('МЕКСИКА форум — путешествия, отдых, курорты и советы туристов'),
        );
        $this->assertSame(
            ['оман', 'маршруты', 'чтопосмотреть', 'локации'],
            $extractor->extract('Оман что посмотреть, маршруты'),
        );
        $this->assertSame(
            ['мальдивы', 'лайфхаки'],
            $extractor->extract('Отзывы об отдыхе на Мальдивах — впечатления и советы туристов'),
        );
        $this->assertSame(
            ['прага', 'чтопосмотреть', 'локации'],
            $extractor->extract('Прага, что посмотреть, интересные места'),
        );
        $this->assertSame(
            ['таиланд', 'лайфхаки'],
            $extractor->extract('Разное о Таиланде — услуги, информация и полезные советы'),
        );
        $this->assertSame(
            ['стамбул', 'чтопосмотреть', 'локации', 'лайфхаки'],
            $extractor->extract('Стамбул — что посмотреть и советы туристам'),
        );
    }

    public function testAppliesWineAndGastronomyRules(): void
    {
        $extractor = new CountryTagExtractor();

        $this->assertSame(['вино'], $extractor->extract('Винные погреба'));
        $this->assertSame(['еда'], $extractor->extract('Гастрономические'));
        $this->assertSame(
            ['тематическиепутешествия', 'маршруты', 'вино', 'еда'],
            $extractor->extract('Тематические путешествия: винные и гастрономические туры'),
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
            ['куба', 'безопасность', 'черныйсписок'],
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
            ['филиппины', 'пляжи', 'чтопосмотреть', 'локации', 'курорты', 'острова'],
            $extractor->extract('Острова Филиппин — лучшие пляжи, курорты и достопримечательности'),
        );
        $this->assertSame(
            ['великобритания', 'маршруты', 'англия', 'шотландия', 'уэльс', 'чтопосмотреть', 'локации'],
            $extractor->extract('Маршруты по Великобритании — что посмотреть в Англии, Шотландии и Уэльсе'),
        );
        $this->assertSame(
            ['нетворкинг', 'горы'],
            $extractor->extract('Поиск компании попутчиков кататься в горы'),
        );
        $this->assertSame(
            ['китай', 'виза', 'документы', 'безвиз', 'транзит', 'въезд'],
            $extractor->extract('Виза в Китай и транзит через Китай — оформление, документы, безвиз'),
        );
        $this->assertSame(
            ['мексика', 'виза', 'въезд'],
            $extractor->extract('Виза в Мексику и таможенные правила'),
        );
        $this->assertSame(
            ['канада', 'виза', 'въезд'],
            $extractor->extract('Подсказки: виза в Канаду'),
        );
        $this->assertSame(
            ['тайвань'],
            $extractor->extract('ТАЙВАНЬ форум — путешествия, отдых и отзывы туристов'),
        );
        $this->assertSame(
            ['gps', 'техника'],
            $extractor->extract('GPS-навигаторы и навигационные карты'),
        );
        $this->assertSame(['gps'], $extractor->extract('GPS'));
        $this->assertSame(['техника'], $extractor->extract('Навигационные карты'));
        $this->assertSame(
            ['фото', 'техника'],
            $extractor->extract('Фотография. Творческие и технические вопросы'),
        );
        $this->assertSame(['техника'], $extractor->extract('Аудиотехника'));
        $this->assertSame(['техника'], $extractor->extract('Радиотехника'));
        $this->assertSame(
            ['техника'],
            $extractor->extract('Телевизоры и аудиотехника: выбор, настройка и ремонт'),
        );
        $this->assertSame(
            ['черногория', 'пляжи', 'экскурсии', 'локации'],
            $extractor->extract('Экскурсии, пляжи, выбор места в Черногории'),
        );
        $this->assertSame(['локации'], $extractor->extract('Выбор места для отдыха'));
        $this->assertSame(['локации'], $extractor->extract('Куда поехать'));
        $this->assertSame(
            ['египет', 'локации', 'новости', 'лайфхаки'],
            $extractor->extract('Туризм в Египте — куда поехать отдыхать, новости и советы'),
        );
        $this->assertSame(
            ['крым', 'пляжи', 'лайфхаки'],
            $extractor->extract('КРЫМ форум — отдых, пляжи и советы туристов'),
        );
        $this->assertSame(
            ['медицина'],
            $extractor->extract('Отзывы о санаториях и пансионатах: лечение и отдых'),
        );
        $this->assertSame(
            ['филиппины', 'маршруты', 'локации'],
            $extractor->extract('Первый раз на Филиппины: куда поехать'),
        );
        $this->assertSame(
            ['армения', 'маршруты', 'чтопосмотреть', 'локации'],
            $extractor->extract('Маршруты по Армении: что посмотреть и куда поехать'),
        );
        $this->assertSame(['острова'], $extractor->extract('Острова'));
        $this->assertSame(['острова'], $extractor->extract('На островах'));
        $this->assertSame(
            ['китай', 'хайнань', 'пляжи', 'отели', 'острова', 'лайфхаки'],
            $extractor->extract('Хайнань и острова Китая — отдых, пляжи, отели и советы путешественников'),
        );
        $this->assertSame(
            ['лайфхаки'],
            $extractor->extract('Общие вопросы о путешествиях — советы, подготовка, обсуждения'),
        );
        $this->assertSame(
            ['узбекистан', 'виза', 'какпопасть'],
            $extractor->extract('Узбекистан: общие вопросы и базовая информация для поездки'),
        );
        $this->assertSame(
            ['виза', 'какпопасть'],
            $extractor->extract('Базовая информация для поездки'),
        );
        $this->assertSame(
            ['снаряжение', 'обувь', 'одежда'],
            $extractor->extract('Туристическое снаряжение. Обувь. Одежда'),
        );
        $this->assertSame(['снаряжение'], $extractor->extract('Снаряжение'));
        $this->assertSame(['обувь'], $extractor->extract('Обувь'));
        $this->assertSame(['одежда'], $extractor->extract('Одежда'));
        $this->assertSame(['учеба', 'образование'], $extractor->extract('Образование'));
        $this->assertSame(
            ['язык', 'учеба', 'образование'],
            $extractor->extract('Учёба за границей — языковые школы, университеты, образование'),
        );
        $this->assertSame(
            ['россия', 'маршруты', 'лайфхаки'],
            $extractor->extract('Туры выходного дня по России — короткие поездки и советы'),
        );
        $this->assertSame(['маршруты'], $extractor->extract('Туры'));
        $this->assertSame(['маршруты'], $extractor->extract('туров'));
        $this->assertSame(['маршруты'], $extractor->extract('турам'));
        $this->assertSame(
            ['испания', 'пляжи'],
            $extractor->extract('ИСПАНИЯ форум — отдых, путешествия, города и пляжи Испании'),
        );
        $this->assertSame(['марокко', 'шоппинг'], $extractor->extract('Шоппинг в Марокко'));
        $this->assertSame(['деньги'], $extractor->extract('Бюджетное путешествие, как экономить в путешествии'));
        $this->assertSame(
            ['камбоджа', 'виза', 'въезд'],
            $extractor->extract('Виза в Камбоджу — оформление, стоимость и правила въезда'),
        );
        $this->assertSame(
            ['швейцария', 'маршруты'],
            $extractor->extract('Швейцария самостоятельно'),
        );
        $this->assertSame(
            ['словения', 'маршруты'],
            $extractor->extract('Словения самостоятельно'),
        );
        $this->assertSame(
            ['япония', 'маршруты'],
            $extractor->extract('Отзывы о Японии — самостоятельные путешествия, фото и впечатления'),
        );
        $this->assertSame(
            ['европа', 'маршруты'],
            $extractor->extract('Путешествия по Европе самостоятельно — общие вопросы'),
        );
        $this->assertSame(
            ['маршруты'],
            $extractor->extract('Мое первое самостоятельное путешествие'),
        );
        $this->assertSame(['черныйсписок'], $extractor->extract('Чёрный список = SUCKS'));
        $this->assertSame(['черныйсписок'], $extractor->extract('Правила черного списка'));
        $this->assertSame(
            ['франция', 'шоппинг', 'рынки'],
            $extractor->extract('Шоппинг и рынки во Франции — магазины, аутлеты, покупки, Tax Free'),
        );
        $this->assertSame(
            ['южнаяамерика', 'виза', 'какпопасть', 'въезд'],
            $extractor->extract('Визы в Южную Америку и пересечение границ'),
        );
        $this->assertSame(['какпопасть', 'въезд'], $extractor->extract('Граница'));
        $this->assertSame(['какпопасть', 'въезд'], $extractor->extract('Пересечение границы'));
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
            ['доминиканскаяреспублика', 'виза', 'доминика', 'въезд', 'какпопасть'],
            $extractor->extract('Виза в Доминикану и таможенные правила'),
        );
    }
}
