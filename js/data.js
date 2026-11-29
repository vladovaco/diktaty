// Obsah formulára: ročníky, témy a pravopisné javy podľa učiva slovenčiny na ZŠ.

export const GRADES = [1, 2, 3, 4, 5, 6, 7, 8, 9];

// Bežný rozsah kontrolného diktátu v danom ročníku (počet slov).
export const DEFAULT_WORDS = { 1: 15, 2: 25, 3: 35, 4: 45, 5: 55, 6: 65, 7: 75, 8: 85, 9: 95 };
export const WORDS_MIN = 10;
export const WORDS_MAX = 150;
export const WORDS_STEP = 5;

// Koľko slov má zvyčajne jedna diktovaná časť vety.
export const CHUNK_WORDS = { 1: 2, 2: 3, 3: 3, 4: 4, 5: 4, 6: 5, 7: 5, 8: 5, 9: 5 };

export const RANDOM_TOPIC = 'Prekvap ma';
export const CUSTOM_TOPIC = 'Vlastná téma';

export const TOPICS = [
  'Zvieratá',
  'Príroda',
  'Škola',
  'Rodina',
  'Kamaráti',
  'Šport',
  'Zima',
  'Leto a prázdniny',
  'Rozprávka',
  'Vesmír',
  'Mesto a dedina',
  'Jedlo',
  'Cestovanie',
  'Slovensko',
];

export const LETTERS = ['b', 'm', 'p', 'r', 's', 'v', 'z'];

// `brief` je zadanie pre model, `label` vidí dieťa.
export const FOCUS = [
  {
    id: 'mix',
    label: 'Zmiešaný pravopis',
    grades: [1, 2, 3, 4, 5, 6, 7, 8, 9],
    brief: 'vyvážená zmes pravopisných javov, ktoré sa v tomto ročníku preberajú',
  },
  {
    id: 'dlzne',
    label: 'Dĺžne',
    grades: [1, 2, 3],
    brief:
      'krátke a dlhé samohlásky: veľa slov s dĺžňom (á, é, í, ó, ú, ý) aj dvojíc, v ktorých dĺžeň mení význam alebo tvar slova',
  },
  {
    id: 'makke-tvrde',
    label: 'i/y po tvrdých a mäkkých',
    grades: [2, 3, 4],
    brief:
      'písanie y/ý po tvrdých spoluhláskach (h, ch, k, g, d, t, n, l) a i/í po mäkkých spoluhláskach (č, dž, š, ž, c, dz, j, ď, ť, ň, ľ)',
  },
  {
    id: 'de-te-ne-le',
    label: 'de, te, ne, le, di, ti, ni, li',
    grades: [2, 3],
    brief:
      'slabiky de, te, ne, le, di, ti, ni, li, ktoré sa vyslovujú mäkko a píšu bez mäkčeňa, v kontraste so slovami s ď, ť, ň, ľ',
  },
  {
    id: 'dvojhlasky',
    label: 'Dvojhlásky, ä, ô',
    grades: [2, 3],
    brief: 'dvojhlásky ia, ie, iu, ô a samohláska ä',
  },
  {
    id: 'vybrane',
    label: 'Vybrané slová',
    grades: [3, 4, 5, 6],
    brief: 'vybrané slová a slová od nich odvodené',
  },
  {
    id: 'velke-pismena',
    label: 'Veľké písmená',
    grades: [2, 3, 4, 5, 6, 7, 8, 9],
    brief:
      'veľké začiatočné písmená vo vlastných menách (osoby, zvieratá, mestá a obce, rieky, pohoria, štáty, sviatky) popri všeobecných podstatných menách, ktoré sa píšu s malým písmenom',
  },
  {
    id: 'spodobovanie',
    label: 'Spodobovanie',
    grades: [3, 4, 5, 6],
    brief:
      'spodobovanie spoluhlások: slová, ktoré sa inak vyslovujú a inak píšu (dub, hríb, sladký, ľahký, vták, prosba, kresba), a predložky s, z, k, v pred slovom',
  },
  {
    id: 'predpony',
    label: 'Predpony a predložky s/z',
    grades: [4, 5, 6, 7],
    brief:
      'rozlišovanie predložiek s/so (s kým, s čím) a z/zo (z koho, z čoho) a predpôn s-, z-, zo-, vz- (zbierať, spievať, zhodiť, schovať, zoskočiť, vzlietnuť)',
  },
  {
    id: 'rytmicke-kratenie',
    label: 'Rytmické krátenie',
    grades: [4, 5, 6, 7, 8, 9],
    brief:
      'pravidlo o rytmickom krátení (krásny, biely, múdry, čítam) aj jeho výnimky (lístie, páví, vtáčí, niektoré tvary slovies a podstatných mien)',
  },
  {
    id: 'podstatne-mena',
    label: 'Koncovky podstatných mien',
    grades: [4, 5, 6, 7],
    brief:
      'i/í a y/ý v pádových koncovkách podstatných mien podľa vzorov (chlap, hrdina, dub, stroj, žena, ulica, dlaň, kosť, mesto, srdce, vysvedčenie, dievča), napríklad s chlapmi, duby, stroje, kosti, o ženách',
  },
  {
    id: 'pridavne-mena',
    label: 'Koncovky prídavných mien',
    grades: [5, 6, 7, 8, 9],
    brief:
      'koncovky prídavných mien podľa vzorov pekný, cudzí, páví, matkin, otcov (pekný chlapec, pekní chlapci, cudzí ľudia, páví chvost, otcovi bratia, matkini rodičia)',
  },
  {
    id: 'cislovky-zamena',
    label: 'Číslovky a zámená',
    grades: [6, 7, 8, 9],
    brief:
      'pravopis čísloviek písaných slovom (piati, siedmi, dvaja, tri razy, päťdesiatdva) a zámen (my a mi, vy a vi, s nami, tí, tie, ich, svoji, moji)',
  },
  {
    id: 'ciarky',
    label: 'Čiarky',
    grades: [5, 6, 7, 8, 9],
    brief:
      'písanie čiarok: viacnásobný vetný člen, oslovenie, prístavok a súvetia (čiarka pred že, aby, keď, lebo, pretože, ktorý, ale; bez čiarky pred a, i, aj, alebo v zlučovacom význame)',
  },
  {
    id: 'priama-rec',
    label: 'Priama reč',
    grades: [4, 5, 6, 7, 8, 9],
    brief:
      'priama reč so slovenskými úvodzovkami „ “: uvádzacia veta pred priamou rečou, za ňou aj uprostred nej, so správnou interpunkciou',
  },
  {
    id: 'cudzie-slova',
    label: 'Cudzie slová',
    grades: [6, 7, 8, 9],
    brief:
      'pravopis zdomácnených slov cudzieho pôvodu: i/y a dĺžne v slovách ako história, fyzika, symbol, rytmus, kino, systém, technika, klíma',
  },
];

// Čím sa má text líšiť podľa ročníka.
export const GRADE_PROFILE = {
  1: 'Veľmi krátke jednoduché vety (3 až 5 slov) z krátkych, bežných slov zo sveta prváka. Žiadne súvetia.',
  2: 'Krátke jednoduché vety (4 až 6 slov) zo známych slov. Najviac jedno jednoduché súvetie so spojkou a.',
  3: 'Jednoduché vety a krátke súvetia (5 až 8 slov), slovná zásoba tretiaka.',
  4: 'Vety so 6 až 9 slovami, jednoduché vety aj súvetia s bežnými spojkami.',
  5: 'Vety so 7 až 11 slovami, striedanie jednoduchých viet a súvetí, bohatšia slovná zásoba.',
  6: 'Vety s 8 až 12 slovami, priraďovacie aj podraďovacie súvetia.',
  7: 'Vety s 9 až 14 slovami, rôzne druhy súvetí, pestrá slovná zásoba.',
  8: 'Vety s 10 až 15 slovami, aj zložené súvetia, štylisticky vyspelejší text.',
  9: 'Vety s 10 až 16 slovami, zložené súvetia, prístavky a vsuvky, text na úrovni deviataka.',
};

export function focusForGrade(grade) {
  return FOCUS.filter((f) => f.grades.includes(grade));
}

function lettersPhrase(letters) {
  if (!letters.length || letters.length === LETTERS.length) return '';
  return ' po ' + letters.join(', ');
}

// Krátky popis zamerania, ktorý sa ukáže pri diktáte ("vybrané slová po b, m · čiarky").
export function focusLabel(ids, letters) {
  return FOCUS.filter((f) => ids.includes(f.id))
    .map((f) => (f.id === 'vybrane' ? f.label + lettersPhrase(letters) : f.label))
    .join(' · ');
}

// Zadanie zamerania pre model.
export function focusBrief(ids, letters) {
  return FOCUS.filter((f) => ids.includes(f.id)).map((f) => {
    if (f.id !== 'vybrane') return f.brief;
    const phrase = lettersPhrase(letters);
    return phrase ? `vybrané slová${phrase} a slová od nich odvodené (iné vybrané slová len výnimočne)` : f.brief;
  });
}
