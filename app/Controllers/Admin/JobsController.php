<?php

namespace App\Controllers\Admin;

use App\Core\Http;
use App\Services\Jobs;

/** Poháňanie fronty úloh z otvorenej stránky administrácie. */
final class JobsController
{
    /** Spracuje jednu úlohu (alebo jej časť) a povie, či ešte niečo čaká. */
    public function run(): void
    {
        ignore_user_abort(true);
        set_time_limit(300);
        $ran = Jobs::runNext();
        Http::jsonResponse(['ran' => $ran, 'open' => Jobs::openCount()]);
    }

    public function status(): void
    {
        Http::jsonResponse(Jobs::status(Http::query('davka') ?: null));
    }
}
