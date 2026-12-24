<?php

namespace App\Support;

final class CsvCell
{
    public static function format(mixed $value): string
    {
        $text = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', '', (string) $value);
        if (preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $text)) {
            return $text;
        }

        return preg_match('/^[\s\p{Z}\p{Cf}\x00-\x1F]*[=+\-@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]/u', $text) ? "'".$text : $text;
    }
}
