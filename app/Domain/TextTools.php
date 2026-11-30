<?php

namespace App\Domain;

/** Práca s textom diktátu: delenie na vety a na diktované časti. */
final class TextTools
{
    private const UPPER = 'A-ZÁÄČĎÉÍĹĽŇÓÔŔŠŤÚÝŽ';

    /** Slová, ktoré sa viažu na nasledujúce slovo – časť nimi nesmie končiť. */
    private const NO_END = [
        'a', 'i', 'aj', 'ani', 'ale', 'alebo', 'či', 'že', 'keď', 'lebo', 'pretože', 'aby', 'ako', 'kde', 'kým', 'no',
        'v', 'vo', 'na', 's', 'so', 'z', 'zo', 'k', 'ku', 'do', 'od', 'odo', 'o', 'u', 'pri', 'po', 'pod', 'nad', 'za',
        'pre', 'cez', 'bez', 'medzi', 'pred', 'popri', 'okolo', 'proti', 'spoza', 'spod', 'ponad', 'popod',
    ];

    /** Príklonky – viažu sa na predchádzajúce slovo, časť nimi nesmie začínať. */
    private const NO_START = ['sa', 'si', 'by', 'som', 'sme', 'ste', 'mi', 'ti', 'mu', 'ho', 'ju', 'jej', 'im', 'nám', 'vám'];

    /** Pred týmito spojkami sa veta delí najprirodzenejšie. */
    private const CONJUNCTIONS = ['a', 'i', 'aj', 'ale', 'alebo', 'ani', 'či', 'že', 'keď', 'lebo', 'pretože', 'aby', 'ako', 'kde', 'kým'];

    public static function normalizeSpaces(?string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $text));
    }

    /** Slovo bez interpunkcie a malými písmenami ("Rybník," -> "rybník"). */
    public static function bare(string $word): string
    {
        return (string) preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', mb_strtolower($word));
    }

    private static function hasWord(string $token): bool
    {
        return preg_match('/[\p{L}\p{N}]/u', $token) === 1;
    }

    public static function countWords(string $text): int
    {
        $text = self::normalizeSpaces($text);
        return $text === '' ? 0 : count(array_filter(explode(' ', $text), [self::class, 'hasWord']));
    }

    /** @return list<string> */
    public static function splitSentences(string $text): array
    {
        $clean = self::normalizeSpaces($text);
        if ($clean === '') {
            return [];
        }
        $boundary = '/(?<=[.!?…]|[.!?…]["“”»\'])\s+(?=[„"«(]?[' . self::UPPER . '0-9])/u';
        return array_values(array_filter(preg_split($boundary, $clean) ?: [$clean], fn ($s) => $s !== ''));
    }

    private static function isBadCut(array $words, int $cut): bool
    {
        return in_array(self::bare($words[$cut - 1]), self::NO_END, true)
            || in_array(self::bare($words[$cut]), self::NO_START, true);
    }

    /** Posunie hranicu časti na najbližšie prirodzené miesto; -1, ak sa nedá. */
    private static function settleCut(array $words, int $cut, int $min): int
    {
        $usable = fn (int $c) => $c > $min && $c < count($words);
        foreach ([$cut, $cut - 1, $cut + 1] as $c) {
            if ($usable($c) && in_array(self::bare($words[$c]), self::CONJUNCTIONS, true)
                && !in_array(self::bare($words[$c - 1]), self::NO_END, true)) {
                return $c;
            }
        }
        // Príklonka patrí k slovu pred sebou (hranica sa posúva dopredu), predložka k slovu za sebou (dozadu).
        $forward = $usable($cut) && in_array(self::bare($words[$cut]), self::NO_START, true);
        $order = $forward ? [$cut + 1, $cut + 2, $cut - 1, $cut - 2] : [$cut, $cut - 1, $cut + 1, $cut - 2, $cut + 2];
        foreach ($order as $c) {
            if ($usable($c) && !self::isBadCut($words, $c)) {
                return $c;
            }
        }
        return $usable($cut) ? $cut : -1;
    }

    private static function splitClause(array $words, int $target, int $max): array
    {
        if (count($words) <= $max) {
            return [$words];
        }
        $pieces = (int) ceil(count($words) / $target);
        $size = count($words) / $pieces;
        $parts = [];
        $start = 0;
        for ($k = 1; $k < $pieces; $k++) {
            $cut = self::settleCut($words, (int) round($k * $size), $start);
            if ($cut === -1) {
                continue;
            }
            $parts[] = array_slice($words, $start, $cut - $start);
            $start = $cut;
        }
        $parts[] = array_slice($words, $start);
        return $parts;
    }

    /**
     * Rozdelí vetu na časti po približne $target slovách, tak ako ju diktuje učiteľka.
     * @return list<string>
     */
    public static function chunkSentence(string $sentence, int $target = 4): array
    {
        $words = [];
        foreach (explode(' ', self::normalizeSpaces($sentence)) as $raw) {
            $last = count($words) - 1;
            // Samostatná pomlčka či úvodzovka nie je slovo – pripojí sa k susedovi.
            if ($last >= 0 && (!self::hasWord($words[$last]) || !self::hasWord($raw))) {
                $words[$last] .= ' ' . $raw;
            } else {
                $words[] = $raw;
            }
        }
        $max = $target + 1;
        if (count($words) <= $max) {
            return [implode(' ', $words)];
        }

        $clauses = [];
        $current = [];
        foreach ($words as $i => $word) {
            $current[] = $word;
            if (preg_match('/[,;:]["“”]?$|\s[–—-]$/u', $word) || $i === count($words) - 1) {
                $clauses[] = $current;
                $current = [];
            }
        }

        $parts = [];
        foreach ($clauses as $clause) {
            foreach (self::splitClause($clause, $target, $max) as $piece) {
                $last = count($parts) - 1;
                $tiny = count($piece) === 1 || ($last >= 0 && count($parts[$last]) === 1);
                if ($last >= 0 && $tiny && count($parts[$last]) + count($piece) <= $max) {
                    $parts[$last] = [...$parts[$last], ...$piece];
                } else {
                    $parts[] = $piece;
                }
            }
        }
        return array_map(fn ($part) => implode(' ', $part), $parts);
    }

    /**
     * Z ľubovoľného textu urobí vety s časťami.
     * @return list<array{text: string, chunks: list<string>}>
     */
    public static function toSentences(string $text, int $chunkWords): array
    {
        return array_map(
            fn ($sentence) => ['text' => $sentence, 'chunks' => self::chunkSentence($sentence, $chunkWords)],
            self::splitSentences($text),
        );
    }

    /**
     * Skontroluje vety z modelu alebo z editora: časti musia po spojení dať presne vetu,
     * inak sa veta rozdelí nanovo.
     * @return list<array{text: string, chunks: list<string>}>
     */
    public static function cleanSentences(array $sentences, int $chunkWords): array
    {
        $clean = [];
        foreach ($sentences as $sentence) {
            $text = self::normalizeSpaces($sentence['text'] ?? '');
            if ($text === '') {
                continue;
            }
            $chunks = array_values(array_filter(array_map([self::class, 'normalizeSpaces'], (array) ($sentence['chunks'] ?? []))));
            $usable = $chunks && implode(' ', $chunks) === $text;
            $clean[] = ['text' => $text, 'chunks' => $usable ? $chunks : self::chunkSentence($text, $chunkWords)];
        }
        return $clean;
    }

    public static function fullText(array $sentences): string
    {
        return implode(' ', array_column($sentences, 'text'));
    }
}
