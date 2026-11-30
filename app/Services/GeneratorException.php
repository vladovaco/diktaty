<?php

namespace App\Services;

/** Chyba pri vymýšľaní diktátu. Správa je určená používateľovi, `detail` do logu a pre správcu. */
final class GeneratorException extends \RuntimeException
{
    public function __construct(string $message, public readonly string $detail = '')
    {
        parent::__construct($message);
    }
}
