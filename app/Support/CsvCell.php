<?php

namespace App\Support;

final class CsvCell
{
    public static function format(mixed $value): string
    {
        $text = (string) $value;
        if (is_numeric($text)) {
            return $text;
        }

        return preg_match('/^[\s\p{Z}\p{Cf}\x00-\x1F]*[=+\-@]/u', $text) ? "'".$text : $text;
    }
}
