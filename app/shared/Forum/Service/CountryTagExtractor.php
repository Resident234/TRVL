<?php

declare(strict_types=1);

namespace app\shared\Forum\Service;

/**
 * Tag rules of the forum pass. A title is matched against:
 * - the country dictionary with Russian case forms (the whole title is
 *   scanned, tags are stored as single lower-case words without spaces or
 *   hyphens: "севернаямакедония", "костарика", "шриланка");
 * - region, place and topic regex rules kept in ForumTitleTagRules.php;
 * - manual overrides for headings whose tag set was curated by hand, kept in
 *   ForumTitleTagOverrides.php. Overrides support forum-id disambiguation for
 *   duplicate titles whose curated tags differ.
 * The prefix and word rules for visa, routes, entry, weather, internet,
 * money, safety, locations, transport and ski resorts are kept below.
 */
final class CountryTagExtractor
{
    private const VISA_TAG = 'виза';

    private const ROUTE_TAG = 'маршруты';

    private const ENTRY_TAG = 'въезд';

    private const WEATHER_TAG = 'погода';

    private const INTERNET_TAG = 'интернет';

    private const MONEY_TAG = 'деньги';

    private const SAFETY_TAG = 'безопасность';

    private const HOW_TO_GET_TAG = 'какпопасть';

    private const LOCATIONS_TAG = 'локации';

    private const WHAT_TO_SEE_TAG = 'чтопосмотреть';

    private const TRANSPORT_TAG = 'транспорт';

    private const SKI_RESORTS_TAG = 'горнолыжныекурорты';

    private const SKIS_TAG = 'лыжи';

    private const SNOWBOARD_TAG = 'сноуборд';

    private const SKIS_DONT_GO_TAG = 'лыжинеедут';

    private const FELL_IN_SNOWDRIFT_TAG = 'упалвсугроб';

    /**
     * Canonical tag names. A canonical name is already lower case and is
     * stored in the tag table as it stands here.
     */
    private const COUNTRIES = [
        'австралия', 'австрия', 'азербайджан', 'албания', 'алжир', 'ангола',
        'андорра', 'аргентина', 'армения', 'афганистан', 'багамы', 'бангладеш',
        'барбадос', 'бахрейн', 'беларусь', 'белиз', 'бельгия', 'бенин',
        'болгария', 'боливия', 'босния и герцеговина', 'ботсвана', 'бразилия',
        'бруней', 'буркина-фасо', 'бурунди', 'бутан', 'вануату', 'ватикан',
        'великобритания', 'венгрия', 'венесуэла', 'вьетнам', 'габон', 'гаити',
        'гайана', 'гамбия', 'гана', 'гватемала', 'гвинея', 'гвинея-бисау',
        'германия', 'гондурас', 'гренада', 'греция', 'грузия', 'дания',
        'джибути', 'доминика', 'доминиканская республика', 'египет', 'замбия',
        'зимбабве', 'израиль', 'индия', 'индонезия', 'иордания', 'ирак', 'иран',
        'ирландия', 'исландия', 'испания', 'италия', 'йемен', 'кабо-верде',
        'казахстан', 'камбоджа', 'камерун', 'канада', 'катар', 'кения', 'кипр',
        'киргизия', 'кирибати', 'китай', 'колумбия', 'коморы', 'конго', 'корея',
        'косово', 'коста-рика', "кот-д'ивуар", 'куба', 'кувейт', 'лаос', 'латвия',
        'лесото', 'либерия', 'ливан', 'ливия', 'литва', 'лихтенштейн',
        'люксембург', 'маврикий', 'мавритания', 'мадагаскар', 'малави',
        'малайзия', 'мали', 'мальдивы', 'мальта', 'марокко', 'маршалловы острова',
        'мексика', 'микронезия', 'мозамбик', 'молдавия', 'монако', 'монголия',
        'мьянма', 'намибия', 'науру', 'непал', 'нигер', 'нигерия', 'нидерланды',
        'никарагуа', 'новая зеландия', 'норвегия', 'оаэ', 'оман', 'пакистан',
        'палау', 'панама', 'папуа новая гвинея', 'парагвай', 'перу', 'польша',
        'португалия', 'россия', 'руанда', 'румыния', 'сальвадор', 'самоа',
        'сан-марино', 'сан-томе и принсипи', 'саудовская аравия',
        'северная корея', 'северная македония', 'сейшелы', 'сенегал',
        'сент-винсент и гренадины', 'сент-китс и невис', 'сент-люсия', 'сербия',
        'сингапур', 'сирия', 'словакия', 'словения', 'соломоновы острова',
        'сомали', 'судан', 'суринам', 'сша', 'сьерра-леоне', 'таджикистан',
        'тайвань', 'таиланд', 'танзания', 'тимор-лесте', 'того', 'тонга',
        'тринидад и тобаго', 'тувалу', 'тунис', 'туркмения', 'турция', 'уганда',
        'узбекистан', 'украина', 'уругвай', 'фиджи', 'филиппины', 'финляндия',
        'франция', 'хорватия', 'центральноафриканская республика', 'чад',
        'черногория', 'чехия', 'чили', 'швейцария', 'швеция', 'шри-ланка',
        'эквадор', 'экваториальная гвинея', 'эритрея', 'эсватини', 'эстония',
        'эфиопия', 'юар', 'южная корея', 'южный судан', 'ямайка', 'япония',
    ];

    /**
     * Common spellings that must land on the same canonical tag.
     *
     * @var array<string, string>
     */
    private const ALIASES = [
        'англия' => 'великобритания',
        'британия' => 'великобритания',
        'багамские острова' => 'багамы',
        'белоруссия' => 'беларусь',
        'босния' => 'босния и герцеговина',
        'герцеговина' => 'босния и герцеговина',
        'восточный тимор' => 'тимор-лесте',
        'голландия' => 'нидерланды',
        'демократическая республика конго' => 'конго',
        'доминикана' => 'доминиканская республика',
        'коморские острова' => 'коморы',
        'кыргызстан' => 'киргизия',
        'македония' => 'северная македония',
        'мальдивские острова' => 'мальдивы',
        'молдова' => 'молдавия',
        'объединенные арабские эмираты' => 'оаэ',
        'свазиленд' => 'эсватини',
        'сейшельские острова' => 'сейшелы',
        'соединенные штаты америки' => 'сша',
        'туркменистан' => 'туркмения',
        'чешская республика' => 'чехия',
        'эмираты' => 'оаэ',
        'южно-африканская республика' => 'юар',
    ];

    /**
     * Words that keep their form inside multi-word country names.
     */
    private const INDECLINABLE_WORDS = [
        'и', 'д', 'коста', 'шри', 'сан', 'сент', 'папуа', 'самоа',
        'никарагуа', 'сьерра', 'кот', 'сша', 'юар',
    ];

    /**
     * Declensions that do not follow the regular suffix rules.
     *
     * @var array<string, array<string, string[]>>
     */
    private const SPECIAL_FORMS = [
        'египет' => [
            'nom' => ['египет'],
            'gen' => ['египта'],
            'dat' => ['египту'],
            'acc' => ['египет'],
            'ins' => ['египтом'],
            'prep' => ['египте'],
        ],
        'острова' => [
            'nom' => ['острова'],
            'gen' => ['островов'],
            'dat' => ['островам'],
            'acc' => ['острова'],
            'ins' => ['островами'],
            'prep' => ['островах'],
        ],
    ];

    /** @var array<string, string>|null match key => canonical tag name */
    private static ?array $_canonicalByKey = null;

    private static ?string $_pattern = null;

    /** @var array<string, array<int, array{0: string, 1: string[]}>>|null */
    private static ?array $_titleRules = null;

    /** @var array{titles: array<string, string[]>, forums: array<int, array{title: string, tags: string[]}>}|null */
    private static ?array $_overrides = null;

    /**
     * Every tag of a forum title: countries, places, regions and topic rules.
     *
     * @return string[]
     */
    public function extract(string $title, ?int $forumId = null): array
    {
        $override = $this->overrideFor($title, $forumId);
        if ($override !== null) {
            if (in_array('арендаавто', $override, true)) {
                $override = array_values(array_diff($override, ['аренда', 'жилье']));
            }
            if (in_array('аренда', $override, true) && !in_array('жилье', $override, true)) {
                $override[] = 'жилье';
            }

            return array_values($override);
        }

        $tags = [];
        $key = $this->matchKey($title);
        $matches = [];
        if ($key !== '' && preg_match_all($this->pattern(), $key, $matches) !== false) {
            $canonicalByKey = $this->canonicalByKey();
            foreach ($matches[0] as $match) {
                $canonical = $canonicalByKey[$match] ?? null;
                if ($canonical !== null) {
                    $tags[$canonical] = true;
                }
            }
        }

        if (preg_match('/^\s*виза\s+в(?:о)?\b/iu', $title) === 1) {
            $tags[self::VISA_TAG] = true;
        }
        if (preg_match('/(?<![\p{L}])маршрут(?:а|у|е|ы|ов|ам|ами|ах|ом)?(?![\p{L}])/iu', $title) === 1) {
            $tags[self::ROUTE_TAG] = true;
        }
        if (preg_match('/(?<![\p{L}])въезд(?:а|у|е|ы|ов|ам|ами|ах|ом)?(?![\p{L}])/iu', $title) === 1) {
            $tags[self::ENTRY_TAG] = true;
        }
        if (preg_match('/(?<![\p{L}])погод(?:а|ы|е|у|ой|ою|ам|ами|ах)?(?![\p{L}])/iu', $title) === 1) {
            $tags[self::WEATHER_TAG] = true;
        }
        if (preg_match('/(?<![\p{L}])интернет(?:а|у|ом|е|ы|ов|ам|ами|ах)?(?![\p{L}])/iu', $title) === 1) {
            $tags[self::INTERNET_TAG] = true;
        }
        if (preg_match('/(?<![\p{L}])(?:деньг(?:и|ам|ами|ах|ой|ою)?|денег)(?![\p{L}])/iu', $title) === 1) {
            $tags[self::MONEY_TAG] = true;
        }
        if (preg_match('/(?<![\p{L}])безопасн(?:ость|ости|остью)(?![\p{L}])/iu', $title) === 1) {
            $tags[self::SAFETY_TAG] = true;
        }
        if (preg_match('/^\s*как\s+сейчас\s+попасть\s+в(?:о)?\s/iu', $title) === 1) {
            $tags[self::HOW_TO_GET_TAG] = true;
        }
        if (preg_match('/^\s*что\s+посмотреть\s+в(?:о)?\s/iu', $title) === 1) {
            $tags[self::LOCATIONS_TAG] = true;
            $tags[self::WHAT_TO_SEE_TAG] = true;
        }
        if (preg_match('/^\s*транспорт\s+в(?:о)?\s/iu', $title) === 1) {
            $tags[self::TRANSPORT_TAG] = true;
        }
        if (preg_match('/^\s*горнолыжные\s+курорты\b/iu', $title) === 1) {
            $tags[self::SKI_RESORTS_TAG] = true;
            $tags[self::SKIS_TAG] = true;
            $tags[self::SKIS_DONT_GO_TAG] = true;
            $tags[self::FELL_IN_SNOWDRIFT_TAG] = true;
        }
        if (preg_match('/(?<![\p{L}])лыж\p{L}*/iu', $title) === 1) {
            $tags[self::SKIS_TAG] = true;
        }
        if (preg_match('/(?<![\p{L}])сноуборд\p{L}*/iu', $title) === 1) {
            $tags[self::SNOWBOARD_TAG] = true;
        }

        $low = mb_strtolower($title, 'UTF-8');
        $low = str_replace('ё', 'е', $low);
        $rules = $this->titleRules();

        $specificAsia = preg_match(
            '~(?<![\p{L}])(?:средн|центральн|южн|северн|восточн)[\p{L}]*\s+ази~u',
            $low,
        ) === 1;
        $hasAustralia = isset($tags['австралия'], $tags['океания']);

        foreach ($rules['region'] as $rule) {
            if (preg_match($rule[0], $low) !== 1) {
                continue;
            }
            foreach ($rule[1] as $tag) {
                if (
                    $tag === 'африка'
                    && (isset($tags['южнаяафрика']) || isset($tags['севернаяафрика'])
                        || isset($tags['западнаяафрика']) || isset($tags['центральнаяафрика']))
                ) {
                    continue;
                }
                if (
                    $tag === 'азия'
                    && ($specificAsia || isset($tags['средняяазия']) || isset($tags['центральнаяазия']))
                ) {
                    continue;
                }
                if ($tag === 'океания' && isset($tags['австралияиокеания'])) {
                    continue;
                }
                if ($tag === 'австралияиокеания' && $hasAustralia) {
                    continue;
                }
                $tags[$tag] = true;
            }
        }
        foreach ($rules['place'] as $rule) {
            if (preg_match($rule[0], $low) !== 1) {
                continue;
            }
            foreach ($rule[1] as $tag) {
                $tags[$tag] = true;
            }
        }
        foreach ($rules['theme'] as $rule) {
            if (preg_match($rule[0], $low) !== 1) {
                continue;
            }
            foreach ($rule[1] as $tag) {
                if ($tag === 'кемпинги' && (isset($tags['кемпинг']) || isset($tags['кемпинги']))) {
                    continue;
                }
                if ($tag === 'курорты' && strpos($low, 'горнолыжн') !== false) {
                    continue;
                }
                $tags[$tag] = true;
            }
        }

        if (isset($tags['арендаавто'])) {
            unset($tags['аренда'], $tags['жилье']);
        }
        if (isset($tags['аренда'])) {
            $tags['жилье'] = true;
        }

        return array_keys($tags);
    }

    /**
     * @return string[]|null
     */
    private function overrideFor(string $title, ?int $forumId): ?array
    {
        if (self::$_overrides === null) {
            $file = __DIR__ . '/ForumTitleTagOverrides.php';
            self::$_overrides = is_file($file)
                ? (array) require $file
                : ['titles' => [], 'forums' => []];
        }
        if ($forumId !== null && isset(self::$_overrides['forums'][$forumId])) {
            $forum = self::$_overrides['forums'][$forumId];
            if (($forum['title'] ?? null) === $title) {
                return array_values($forum['tags'] ?? []);
            }
        }
        if (isset(self::$_overrides['titles'][$title])) {
            return array_values(self::$_overrides['titles'][$title]);
        }

        return null;
    }

    /**
     * @return array<string, array<int, array{0: string, 1: string[]}>>
     */
    private function titleRules(): array
    {
        if (self::$_titleRules === null) {
            self::$_titleRules = (array) require __DIR__ . '/ForumTitleTagRules.php';
        }

        return self::$_titleRules;
    }

    /**
     * Lower case, ё folded to е, every run of non-letters turned into one
     * space: "Коста-Рика" and "Коста Рика" become the same key.
     */
    private function matchKey(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = str_replace('ё', 'е', $value);
        $value = (string)preg_replace('/[^\p{L}]+/u', ' ', $value);
        return trim($value);
    }

    /**
     * @return array<string, string>
     */
    private function canonicalByKey(): array
    {
        if (self::$_canonicalByKey === null) {
            $map = [];
            foreach (self::COUNTRIES as $country) {
                $this->addCountryForms($map, $this->matchKey($country), $country);
            }
            foreach (self::ALIASES as $alias => $country) {
                $this->addCountryForms($map, $this->matchKey($alias), $country);
            }
            uksort($map, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
            self::$_canonicalByKey = $map;
        }

        return self::$_canonicalByKey;
    }

    /**
     * @param array<string, string> $map
     */
    private function addCountryForms(array &$map, string $nameKey, string $tag): void
    {
        $tag = str_replace([' ', '-', '’', "'"], '', mb_strtolower($tag, 'UTF-8'));
        $words = explode(' ', $nameKey);
        foreach ($this->phraseForms($words) as $form) {
            if ($form !== '') {
                $map[$form] = $tag;
            }
        }
    }

    /**
     * Every case form of a multi-word country name, aligned by case:
     * "северной македонии", "южную корею", "новая зеландия".
     *
     * @param string[] $words
     * @return string[]
     */
    private function phraseForms(array $words): array
    {
        $wordForms = [];
        foreach ($words as $word) {
            $wordForms[] = $this->wordCaseForms($word);
        }

        $forms = [];
        foreach (['nom', 'gen', 'dat', 'acc', 'ins', 'prep'] as $case) {
            $variants = [''];
            foreach ($wordForms as $single) {
                $next = [];
                $choices = $single[$case] ?? $single['nom'];
                foreach ($variants as $prefix) {
                    foreach ($choices as $choice) {
                        $next[] = $prefix === '' ? $choice : $prefix . ' ' . $choice;
                    }
                }
                $variants = $next;
            }
            foreach ($variants as $variant) {
                $forms[$variant] = true;
            }
        }

        return array_keys($forms);
    }

    /**
     * @return array<string, string[]>
     */
    private function wordCaseForms(string $word): array
    {
        if ($word === '' || mb_strlen($word, 'UTF-8') <= 1 || in_array($word, self::INDECLINABLE_WORDS, true)) {
            return $this->sameInEveryCase($word);
        }
        if (isset(self::SPECIAL_FORMS[$word])) {
            return self::SPECIAL_FORMS[$word];
        }

        if (str_ends_with($word, 'ая') || str_ends_with($word, 'яя')) {
            $soft = str_ends_with($word, 'яя');
            $stem = mb_substr($word, 0, -2, 'UTF-8');
            $oblique = $stem . ($soft ? 'ей' : 'ой');
            return [
                'nom' => [$word],
                'gen' => [$oblique],
                'dat' => [$oblique],
                'acc' => [$stem . ($soft ? 'юю' : 'ую')],
                'ins' => [$oblique, $oblique . 'ю'],
                'prep' => [$oblique],
            ];
        }
        if (str_ends_with($word, 'ые') || str_ends_with($word, 'ие')) {
            $soft = str_ends_with($word, 'ие');
            $stem = mb_substr($word, 0, -2, 'UTF-8');
            $gen = $stem . ($soft ? 'их' : 'ых');
            $dat = $stem . ($soft ? 'им' : 'ым');
            $ins = $stem . ($soft ? 'ими' : 'ыми');
            return [
                'nom' => [$word],
                'gen' => [$gen],
                'dat' => [$dat],
                'acc' => [$word],
                'ins' => [$ins],
                'prep' => [$gen],
            ];
        }
        if (str_ends_with($word, 'овы')) {
            $stem = mb_substr($word, 0, -1, 'UTF-8');
            return [
                'nom' => [$word],
                'gen' => [$stem . 'ых'],
                'dat' => [$stem . 'ым'],
                'acc' => [$word],
                'ins' => [$stem . 'ыми'],
                'prep' => [$stem . 'ых'],
            ];
        }
        if (str_ends_with($word, 'ия')) {
            $stem = mb_substr($word, 0, -2, 'UTF-8');
            return [
                'nom' => [$word],
                'gen' => [$stem . 'ии'],
                'dat' => [$stem . 'ии'],
                'acc' => [$stem . 'ию'],
                'ins' => [$stem . 'ией', $stem . 'иею'],
                'prep' => [$stem . 'ии'],
            ];
        }
        if (str_ends_with($word, 'а')) {
            $stem = mb_substr($word, 0, -1, 'UTF-8');
            $last = mb_substr($stem, -1, 1, 'UTF-8');
            $hush = in_array($last, ['г', 'к', 'х', 'ж', 'ч', 'ш', 'щ'], true);
            $sibilant = in_array($last, ['ж', 'ч', 'ш', 'щ', 'ц'], true);
            return [
                'nom' => [$word],
                'gen' => [$stem . ($hush ? 'и' : 'ы')],
                'dat' => [$stem . 'е'],
                'acc' => [$stem . 'у'],
                'ins' => $sibilant ? [$stem . 'ей', $stem . 'ею'] : [$stem . 'ой', $stem . 'ою'],
                'prep' => [$stem . 'е'],
            ];
        }
        if (str_ends_with($word, 'я')) {
            $stem = mb_substr($word, 0, -1, 'UTF-8');
            return [
                'nom' => [$word],
                'gen' => [$stem . 'и'],
                'dat' => [$stem . 'е'],
                'acc' => [$stem . 'ю'],
                'ins' => [$stem . 'ей', $stem . 'ею'],
                'prep' => [$stem . 'е'],
            ];
        }
        if (str_ends_with($word, 'ь')) {
            $stem = mb_substr($word, 0, -1, 'UTF-8');
            return [
                'nom' => [$word],
                'gen' => [$stem . 'я', $stem . 'и'],
                'dat' => [$stem . 'ю', $stem . 'и'],
                'acc' => [$word],
                'ins' => [$stem . 'ем', $stem . 'ью'],
                'prep' => [$stem . 'е', $stem . 'и'],
            ];
        }
        if (str_ends_with($word, 'й')) {
            $stem = mb_substr($word, 0, -1, 'UTF-8');
            return [
                'nom' => [$word],
                'gen' => [$stem . 'я'],
                'dat' => [$stem . 'ю'],
                'acc' => [$word],
                'ins' => [$stem . 'ем'],
                'prep' => [$stem . (str_ends_with($word, 'ий') ? 'и' : 'е')],
            ];
        }
        if (str_ends_with($word, 'ы')) {
            $stem = mb_substr($word, 0, -1, 'UTF-8');
            return [
                'nom' => [$word],
                'gen' => [$stem, $stem . 'ов'],
                'dat' => [$stem . 'ам'],
                'acc' => [$word],
                'ins' => [$stem . 'ами'],
                'prep' => [$stem . 'ах'],
            ];
        }
        $last = mb_substr($word, -1, 1, 'UTF-8');
        if (in_array($last, ['о', 'е', 'ё', 'у', 'ю', 'э', 'и'], true)) {
            return $this->sameInEveryCase($word);
        }

        return [
            'nom' => [$word],
            'gen' => [$word . 'а'],
            'dat' => [$word . 'у'],
            'acc' => [$word],
            'ins' => [$word . 'ом'],
            'prep' => [$word . 'е'],
        ];
    }

    /**
     * @return array<string, string[]>
     */
    private function sameInEveryCase(string $word): array
    {
        return [
            'nom' => [$word],
            'gen' => [$word],
            'dat' => [$word],
            'acc' => [$word],
            'ins' => [$word],
            'prep' => [$word],
        ];
    }

    /**
     * One alternation of every known name, longest first, so "Босния и
     * Герцеговина" wins over "Босния" at the same position.
     */
    private function pattern(): string
    {
        if (self::$_pattern === null) {
            $keys = array_keys($this->canonicalByKey());
            $alternatives = array_map(
                static fn (string $key): string => preg_quote($key, '/'),
                $keys,
            );
            self::$_pattern = '/(?<![\p{L}])(' . implode('|', $alternatives) . ')(?![\p{L}])/u';
        }

        return self::$_pattern;
    }
}
