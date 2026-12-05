<?php

namespace App\Support;

final class ProductDescription
{
    public static function html(string $value): string
    {
        $value = e($value);
        $value = preg_replace('/\*\*([^*\r\n]+)\*\*/u', '<strong>$1</strong>', $value);
        $value = preg_replace('/\*([^*\r\n]+)\*/u', '<em>$1</em>', $value);
        $value = preg_replace('/^- /m', '• ', $value);

        return nl2br($value, false);
    }
}
