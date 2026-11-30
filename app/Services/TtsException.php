<?php

namespace App\Services;

/** Chyba pri výrobe hlasu. Správa je určená používateľovi, `detail` do logu a pre správcu. */
final class TtsException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status = 0, public readonly string $detail = '')
    {
        parent::__construct($message);
    }
}
