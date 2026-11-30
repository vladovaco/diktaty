<?php

// Malé pomocné funkcie dostupné všade (šablóny aj kód).

use App\Core\App;
use App\Core\Csrf;
use App\Core\Db;

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Hodnota z konfigurácie, kľúč s bodkami: config('app.url'). */
function config(string $key, mixed $default = null): mixed
{
    $value = App::$config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function db(): Db
{
    return App::db();
}

/** Aktuálny čas vo formáte pre stĺpce DATETIME. */
function now(int $offsetSeconds = 0): string
{
    return date('Y-m-d H:i:s', time() + $offsetSeconds);
}

/** Úplná adresa pre e-maily a presmerovania zo Stripe. */
function absolute_url(string $path = '/'): string
{
    return rtrim((string) config('app.url'), '/') . '/' . ltrim($path, '/');
}

/** Cesta k statickému súboru s verziou podľa času zmeny (obchádza cache prehliadača). */
function asset(string $path): string
{
    $file = App::$root . '/public/assets/' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;
    return '/assets/' . ltrim($path, '/') . '?v=' . $version;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Vypíše hodnotu, alebo zvýraznené „doplniť“, keď ešte chýba (právne texty, päta). */
function fill(?string $value, string $what): string
{
    $value = trim((string) $value);
    return $value !== '' ? e($value) : '<mark class="todo">[doplniť: ' . e($what) . ']</mark>';
}

/** Slovenské skloňovanie po číslovke: plural(3, ['slovo', 'slová', 'slov']) -> "3 slová". */
function plural(int $count, array $forms): string
{
    $form = $count === 1 ? $forms[0] : ($count >= 2 && $count <= 4 ? $forms[1] : $forms[2]);
    return $count . ' ' . $form;
}

function words_text(int $count): string
{
    return plural($count, ['slovo', 'slová', 'slov']);
}

function money(float $eur): string
{
    return number_format($eur, 2, ',', ' ') . ' €';
}

function usd(float $amount, int $decimals = 2): string
{
    return '$' . number_format($amount, $decimals, '.', ' ');
}

/** Dátum v slovenskom zápise: "29. 11. 2026". */
function sk_date(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '';
    }
    return date($withTime ? 'j. n. Y H:i' : 'j. n. Y', strtotime($datetime));
}

/** SVG ikona zo spoločného zoznamu symbolov v šablóne. */
function icon(string $name, string $class = ''): string
{
    $class = trim('icon ' . $class);
    return '<svg class="' . e($class) . '" aria-hidden="true"><use href="#i-' . e($name) . '"/></svg>';
}

/** Jedna „tabletka“ s prepínačom (radio / checkbox) – spoločný prvok formulárov. */
function chip(string $type, string $name, string $value, string $label, bool $checked = false, array $attrs = []): string
{
    $extra = '';
    foreach ($attrs as $key => $attr) {
        $extra .= ' ' . e($key) . '="' . e($attr) . '"';
    }
    return '<label class="chip"><input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '"'
        . ($checked ? ' checked' : '') . $extra . '><span class="chip-face">' . e($label) . '</span></label>';
}
