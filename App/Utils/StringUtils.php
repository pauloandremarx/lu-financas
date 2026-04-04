<?php

namespace App\Utils;

class StringUtils
{
    public static function sanitizeFilename(string $filename): string
    {
        $filename = iconv('UTF-8', 'ASCII//TRANSLIT', $filename);
        $filename = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $filename);
        $filename = preg_replace('/_{2,}/', '_', $filename);
        $filename = trim($filename, '_');
        $filename = substr($filename, 0, 50);
        return $filename ?: 'contrato';
    }
}
