<?php

namespace App\Domain;

/** Ročníky, témy a pravopisné javy podľa učiva slovenčiny na základnej škole. */
final class Taxonomy
{
    public const GRADES = [1, 2, 3, 4, 5, 6, 7, 8, 9];

    /** Bežný rozsah kontrolného diktátu v danom ročníku (počet slov). */
    public const DEFAULT_WORDS = [1 => 15, 2 => 25, 3 => 35, 4 => 45, 5 => 55, 6 => 65, 7 => 75, 8 => 85, 9 => 95];
    public const WORDS_MIN = 10;
    public const WORDS_STEP = 5;

    /** Koľko slov má zvyčajne jedna diktovaná časť vety. */
    public const CHUNK_WORDS = [1 => 2, 2 => 3, 3 => 3, 4 => 4, 5 => 4, 6 => 5, 7 => 5, 8 => 5, 9 => 5];

    public const TOPICS = [
        'Zvieratá', 'Príroda', 'Škola', 'Rodina', 'Kamaráti', 'Šport', 'Zima', 'Leto a prázdniny',
        'Rozprávka', 'Vesmír', 'Mesto a dedina', 'Jedlo', 'Cestovanie', 'Slovensko',
    ];

    public const LETTERS = ['b', 'm', 'p', 'r', 's', 'v', 'z'];

    private const ALL = [1, 2, 3, 4, 5, 6, 7, 8, 9];

    /** `brief` je zadanie pre model, `label` vidí používateľ. Javy s kľúčom `parent` sa vo formulári skrývajú pod rodiča. */
    public const FOCUS = [
        'mix' => [
            'label' => 'Zmiešaný pravopis',
            'grades' => self::ALL,
            'brief' => 'vyvážená zmes pravopisných javov, ktoré sa v tomto ročníku preberajú',
        ],
        'dlzne' => [
            'label' => 'Dĺžne',
            'grades' => [1, 2, 3],
            'brief' => 'krátke a dlhé samohlásky: veľa slov s dĺžňom (á, é, í, ó, ú, ý) aj dvojíc, v ktorých dĺžeň mení význam alebo tvar slova',
        ],
        'makke-tvrde' => [
            'label' => 'i/y po tvrdých a mäkkých',
            'grades' => [2, 3, 4],
            'brief' => 'písanie y/ý po tvrdých spoluhláskach (h, ch, k, g, d, t, n, l) a i/í po mäkkých spoluhláskach (č, dž, š, ž, c, dz, j, ď, ť, ň, ľ)',
        ],
        'de-te-ne-le' => [
            'label' => 'de, te, ne, le, di, ti, ni, li',
            'grades' => [2, 3],
            'brief' => 'slabiky de, te, ne, le, di, ti, ni, li, ktoré sa vyslovujú mäkko a píšu bez mäkčeňa, v kontraste so slovami s ď, ť, ň, ľ',
        ],
        'dvojhlasky' => [
            'label' => 'Dvojhlásky, ä, ô',
            'grades' => [2, 3],
            'brief' => 'dvojhlásky ia, ie, iu, ô a samohláska ä',
        ],
        'vybrane' => [
            'label' => 'Vybrané slová',
            'grades' => [3, 4, 5, 6],
            'brief' => 'vybrané slová a slová od nich odvodené',
        ],
        'vybrane-b' => ['label' => 'Vybrané slová po b', 'grades' => [3, 4, 5, 6], 'parent' => 'vybrane', 'letter' => 'b'],
        'vybrane-m' => ['label' => 'Vybrané slová po m', 'grades' => [3, 4, 5, 6], 'parent' => 'vybrane', 'letter' => 'm'],
        'vybrane-p' => ['label' => 'Vybrané slová po p', 'grades' => [3, 4, 5, 6], 'parent' => 'vybrane', 'letter' => 'p'],
        'vybrane-r' => ['label' => 'Vybrané slová po r', 'grades' => [3, 4, 5, 6], 'parent' => 'vybrane', 'letter' => 'r'],
        'vybrane-s' => ['label' => 'Vybrané slová po s', 'grades' => [3, 4, 5, 6], 'parent' => 'vybrane', 'letter' => 's'],
        'vybrane-v' => ['label' => 'Vybrané slová po v', 'grades' => [3, 4, 5, 6], 'parent' => 'vybrane', 'letter' => 'v'],
        'vybrane-z' => ['label' => 'Vybrané slová po z', 'grades' => [3, 4, 5, 6], 'parent' => 'vybrane', 'letter' => 'z'],
        'velke-pismena' => [
            'label' => 'Veľké písmená',
            'grades' => [2, 3, 4, 5, 6, 7, 8, 9],
            'brief' => 'veľké začiatočné písmená vo vlastných menách (osoby, zvieratá, mestá a obce, rieky, pohoria, štáty, sviatky) popri všeobecných podstatných menách, ktoré sa píšu s malým písmenom',
        ],
        'spodobovanie' => [
            'label' => 'Spodobovanie',
            'grades' => [3, 4, 5, 6],
            'brief' => 'spodobovanie spoluhlások: slová, ktoré sa inak vyslovujú a inak píšu (dub, hríb, sladký, ľahký, vták, prosba, kresba), a predložky s, z, k, v pred slovom',
        ],
        'predpony' => [
            'label' => 'Predpony a predložky s/z',
            'grades' => [4, 5, 6, 7],
            'brief' => 'rozlišovanie predložiek s/so (s kým, s čím) a z/zo (z koho, z čoho) a predpôn s-, z-, zo-, vz- (zbierať, spievať, zhodiť, schovať, zoskočiť, vzlietnuť)',
        ],
        'rytmicke-kratenie' => [
            'label' => 'Rytmické krátenie',
            'grades' => [4, 5, 6, 7, 8, 9],
            'brief' => 'pravidlo o rytmickom krátení (krásny, biely, múdry, čítam) aj jeho výnimky (lístie, páví, vtáčí, niektoré tvary slovies a podstatných mien)',
        ],
        'podstatne-mena' => [
            'label' => 'Koncovky podstatných mien',
            'grades' => [4, 5, 6, 7],
            'brief' => 'i/í a y/ý v pádových koncovkách podstatných mien podľa vzorov (chlap, hrdina, dub, stroj, žena, ulica, dlaň, kosť, mesto, srdce, vysvedčenie, dievča), napríklad s chlapmi, duby, stroje, kosti, o ženách',
        ],
        'pridavne-mena' => [
            'label' => 'Koncovky prídavných mien',
            'grades' => [5, 6, 7, 8, 9],
            'brief' => 'koncovky prídavných mien podľa vzorov pekný, cudzí, páví, matkin, otcov (pekný chlapec, pekní chlapci, cudzí ľudia, páví chvost, otcovi bratia, matkini rodičia)',
        ],
        'cislovky-zamena' => [
            'label' => 'Číslovky a zámená',
            'grades' => [6, 7, 8, 9],
            'brief' => 'pravopis čísloviek písaných slovom (piati, siedmi, dvaja, tri razy, päťdesiatdva) a zámen (my a mi, vy a vi, s nami, tí, tie, ich, svoji, moji)',
        ],
        'ciarky' => [
            'label' => 'Čiarky',
            'grades' => [5, 6, 7, 8, 9],
            'brief' => 'písanie čiarok: viacnásobný vetný člen, oslovenie, prístavok a súvetia (čiarka pred že, aby, keď, lebo, pretože, ktorý, ale; bez čiarky pred a, i, aj, alebo v zlučovacom význame)',
        ],
        'priama-rec' => [
            'label' => 'Priama reč',
            'grades' => [4, 5, 6, 7, 8, 9],
            'brief' => 'priama reč so slovenskými úvodzovkami „ “: uvádzacia veta pred priamou rečou, za ňou aj uprostred nej, so správnou interpunkciou',
        ],
        'cudzie-slova' => [
            'label' => 'Cudzie slová',
            'grades' => [6, 7, 8, 9],
            'brief' => 'pravopis zdomácnených slov cudzieho pôvodu: i/y a dĺžne v slovách ako história, fyzika, symbol, rytmus, kino, systém, technika, klíma',
        ],
    ];

    /** Čím sa má text líšiť podľa ročníka. */
    public const GRADE_PROFILE = [
        1 => 'Veľmi krátke jednoduché vety (3 až 5 slov) z krátkych, bežných slov zo sveta prváka. Žiadne súvetia.',
        2 => 'Krátke jednoduché vety (4 až 6 slov) zo známych slov. Najviac jedno jednoduché súvetie so spojkou a.',
        3 => 'Jednoduché vety a krátke súvetia (5 až 8 slov), slovná zásoba tretiaka.',
        4 => 'Vety so 6 až 9 slovami, jednoduché vety aj súvetia s bežnými spojkami.',
        5 => 'Vety so 7 až 11 slovami, striedanie jednoduchých viet a súvetí, bohatšia slovná zásoba.',
        6 => 'Vety s 8 až 12 slovami, priraďovacie aj podraďovacie súvetia.',
        7 => 'Vety s 9 až 14 slovami, rôzne druhy súvetí, pestrá slovná zásoba.',
        8 => 'Vety s 10 až 15 slovami, aj zložené súvetia, štylisticky vyspelejší text.',
        9 => 'Vety s 10 až 16 slovami, zložené súvetia, prístavky a vsuvky, text na úrovni deviataka.',
    ];

    public static function isGrade(int $grade): bool
    {
        return in_array($grade, self::GRADES, true);
    }

    /** Javy, ktoré sa vo formulári ukazujú ako samostatné voľby (bez písmen vybraných slov). */
    public static function mainFocus(): array
    {
        return array_filter(self::FOCUS, fn ($focus) => !isset($focus['parent']));
    }

    /**
     * Z odoslaného formulára (zaškrtnuté javy + písmená) urobí platný zoznam ID pre daný ročník.
     * Vybrané slová s časťou písmen sa rozpíšu na vybrane-b, vybrane-m…
     */
    public static function normalizeFocus(array $ids, array $letters, int $grade): array
    {
        $result = [];
        foreach ($ids as $id) {
            $focus = self::FOCUS[$id] ?? null;
            if (!$focus || !in_array($grade, $focus['grades'], true)) {
                continue;
            }
            if ($id === 'vybrane') {
                $picked = array_values(array_intersect(self::LETTERS, $letters));
                if ($picked && count($picked) < count(self::LETTERS)) {
                    foreach ($picked as $letter) {
                        $result[] = 'vybrane-' . $letter;
                    }
                    continue;
                }
            }
            $result[] = $id;
        }
        $result = array_values(array_unique($result));
        // Zmiešaný pravopis sa nekombinuje s konkrétnymi javmi.
        if (!$result || in_array('mix', $result, true)) {
            return ['mix'];
        }
        return $result;
    }

    private static function lettersOf(array $ids): array
    {
        $letters = [];
        foreach ($ids as $id) {
            if (isset(self::FOCUS[$id]['letter'])) {
                $letters[] = self::FOCUS[$id]['letter'];
            }
        }
        return $letters;
    }

    /** Krátky popis zamerania pre ľudí: "Vybrané slová po b, m · Čiarky". */
    public static function focusLabel(array $ids): string
    {
        $labels = [];
        $letters = self::lettersOf($ids);
        if ($letters) {
            $labels[] = 'Vybrané slová po ' . implode(', ', $letters);
        }
        foreach ($ids as $id) {
            if (isset(self::FOCUS[$id]) && !isset(self::FOCUS[$id]['letter'])) {
                $labels[] = self::FOCUS[$id]['label'];
            }
        }
        return implode(' · ', $labels);
    }

    /** Zadanie zamerania pre model. */
    public static function focusBrief(array $ids): string
    {
        $briefs = [];
        $letters = self::lettersOf($ids);
        if ($letters) {
            $briefs[] = 'vybrané slová po ' . implode(', ', $letters) . ' a slová od nich odvodené (iné vybrané slová len výnimočne)';
        }
        foreach ($ids as $id) {
            if (isset(self::FOCUS[$id]['brief'])) {
                $briefs[] = self::FOCUS[$id]['brief'];
            }
        }
        return implode('; ', $briefs);
    }

    /** Ktoré ID v databáze zodpovedajú filtru: „Vybrané slová po b“ nájde aj diktáty na všetky vybrané slová. */
    public static function focusFilterIds(string $id): array
    {
        if ($id === 'vybrane') {
            return ['vybrane', ...array_map(fn ($letter) => 'vybrane-' . $letter, self::LETTERS)];
        }
        if (isset(self::FOCUS[$id]['parent'])) {
            return [$id, self::FOCUS[$id]['parent']];
        }
        return [$id];
    }
}
