// Práca s textom diktátu: delenie na vety a na diktované časti.

const UPPER = 'A-ZÁÄČĎÉÍĹĽŇÓÔŔŠŤÚÝŽ';
const HAS_WORD = /[\p{L}\p{N}]/u;

// Slová, ktoré sa viažu na nasledujúce slovo – časť nimi nesmie končiť.
const NO_END = new Set([
  'a', 'i', 'aj', 'ani', 'ale', 'alebo', 'či', 'že', 'keď', 'lebo', 'pretože', 'aby', 'ako', 'kde', 'kým', 'no',
  'v', 'vo', 'na', 's', 'so', 'z', 'zo', 'k', 'ku', 'do', 'od', 'odo', 'o', 'u', 'pri', 'po', 'pod', 'nad', 'za',
  'pre', 'cez', 'bez', 'medzi', 'pred', 'popri', 'okolo', 'proti', 'spoza', 'spod', 'ponad', 'popod',
]);

// Príklonky – viažu sa na predchádzajúce slovo, časť nimi nesmie začínať.
const NO_START = new Set(['sa', 'si', 'by', 'som', 'sme', 'ste', 'mi', 'ti', 'mu', 'ho', 'ju', 'jej', 'im', 'nám', 'vám']);

// Pred týmito spojkami sa veta delí najprirodzenejšie.
const CONJUNCTIONS = new Set(['a', 'i', 'aj', 'ale', 'alebo', 'ani', 'či', 'že', 'keď', 'lebo', 'pretože', 'aby', 'ako', 'kde', 'kým']);

export function normalizeSpaces(text) {
  return String(text ?? '').replace(/\s+/g, ' ').trim();
}

// Slovo bez interpunkcie a malými písmenami ("Rybník," -> "rybník").
export function bare(word) {
  return word.toLowerCase().replace(/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/gu, '');
}

export function countWords(text) {
  return normalizeSpaces(text).split(' ').filter((w) => HAS_WORD.test(w)).length;
}

export function splitSentences(text) {
  const clean = normalizeSpaces(text);
  const boundary = new RegExp(`([.!?…]+["“”»']?)\\s+(?=[„"«(]?[${UPPER}0-9])`, 'g');
  const sentences = [];
  let start = 0;
  let match;
  while ((match = boundary.exec(clean))) {
    sentences.push(clean.slice(start, match.index + match[1].length));
    start = boundary.lastIndex;
  }
  if (start < clean.length) sentences.push(clean.slice(start));
  return sentences.filter(Boolean);
}

function isBadCut(words, cut) {
  return NO_END.has(bare(words[cut - 1])) || NO_START.has(bare(words[cut]));
}

// Posunie hranicu časti na najbližšie prirodzené miesto.
function settleCut(words, cut, min) {
  const usable = (c) => c > min && c < words.length;
  for (const c of [cut, cut - 1, cut + 1]) {
    if (usable(c) && CONJUNCTIONS.has(bare(words[c])) && !NO_END.has(bare(words[c - 1]))) return c;
  }
  // Príklonka patrí k slovu pred sebou (hranica sa posúva dopredu), predložka k slovu za sebou (dozadu).
  const forward = usable(cut) && NO_START.has(bare(words[cut]));
  const order = forward ? [cut + 1, cut + 2, cut - 1, cut - 2] : [cut, cut - 1, cut + 1, cut - 2, cut + 2];
  for (const c of order) {
    if (usable(c) && !isBadCut(words, c)) return c;
  }
  return usable(cut) ? cut : -1;
}

function splitClause(words, target, max) {
  if (words.length <= max) return [words];
  const pieces = Math.ceil(words.length / target);
  const size = words.length / pieces;
  const parts = [];
  let start = 0;
  for (let k = 1; k < pieces; k++) {
    const cut = settleCut(words, Math.round(k * size), start);
    if (cut === -1) continue;
    parts.push(words.slice(start, cut));
    start = cut;
  }
  parts.push(words.slice(start));
  return parts;
}

// Rozdelí vetu na časti po približne `target` slovách, tak ako ju diktuje učiteľka.
export function chunkSentence(sentence, target = 4) {
  const words = [];
  for (const raw of normalizeSpaces(sentence).split(' ')) {
    const last = words.length - 1;
    // Samostatná pomlčka či úvodzovka nie je slovo – pripojí sa k susedovi.
    if (last >= 0 && !HAS_WORD.test(words[last])) words[last] += ' ' + raw;
    else if (last >= 0 && !HAS_WORD.test(raw)) words[last] += ' ' + raw;
    else words.push(raw);
  }
  const max = target + 1;
  if (words.length <= max) return [words.join(' ')];

  const clauses = [];
  let current = [];
  words.forEach((word, i) => {
    current.push(word);
    if (/[,;:]["“”]?$|\s[–—-]$/.test(word) || i === words.length - 1) {
      clauses.push(current);
      current = [];
    }
  });

  const parts = [];
  for (const clause of clauses.flatMap((c) => splitClause(c, target, max))) {
    const last = parts[parts.length - 1];
    const tiny = clause.length === 1 || (last && last.length === 1);
    if (last && tiny && last.length + clause.length <= max) last.push(...clause);
    else parts.push([...clause]);
  }
  return parts.map((p) => p.join(' '));
}

// Rozloží text na slová a to, čo je medzi nimi, aby sa dali slová zvýrazniť.
export function tokenize(text) {
  return text.split(/([\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*)/u).filter((t) => t !== '');
}

export function isWord(token) {
  return HAS_WORD.test(token);
}
