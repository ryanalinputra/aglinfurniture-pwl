<?php

declare(strict_types=1);

namespace App\Support;

final class SpreadsheetSanitizer
{
    private function __construct() {}

    /**
     * Mencegah Excel/CSV Formula Injection (DDE) dengan menambahkan prefiks apostrof
     * pada teks yang diawali karakter formula (=, +, -, @, tab, atau CR).
     */
    public static function escapeFormula(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (
            preg_match('/^[\t\r\n]*[=+\-@]/', $value) === 1
            || str_starts_with($value, "\t")
            || str_starts_with($value, "\r")
        ) {
            return "'".$value;
        }

        return $value;
    }
}
