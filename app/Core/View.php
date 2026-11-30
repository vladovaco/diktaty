<?php

namespace App\Core;

/** Vykresľovanie PHP šablón z app/Views do rozloženia stránky. */
final class View
{
    /** Vykreslí šablónu (bez rozloženia) a vráti HTML. Názvy s __ nekolidujú s premennými šablóny. */
    public static function render(string $__template, array $__vars = []): string
    {
        extract($__vars, EXTR_SKIP);
        ob_start();
        require App::$root . '/app/Views/' . $__template . '.php';
        return (string) ob_get_clean();
    }

    /**
     * Pošle celú stránku. Rozloženia: 'site' (verejné stránky), 'app' (prihlásený používateľ),
     * 'player' (diktovanie na celú obrazovku), 'admin'.
     */
    public static function show(string $template, array $data = [], string $layout = 'app'): void
    {
        $data['title'] ??= config('app.name');
        $content = self::render($template, $data);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo self::render('layouts/' . $layout, $data + ['content' => $content, 'flash' => Http::takeFlash()]);
    }
}
