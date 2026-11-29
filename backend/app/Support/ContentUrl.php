<?php

namespace App\Support;

class ContentUrl
{
    public static function image(?string $value): ?string
    {
        if ($value && (preg_match(UploadedImage::PATH_PATTERN, $value)
            || preg_match('~^/adb/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:jpe?g|png|webp)$~iD', $value))) {
            return $value;
        }

        return null;
    }

    public static function web(?string $value): ?string
    {
        if (! $value || preg_match('/[\x00-\x20\x7F\\\\]/', $value) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }
        $parts = parse_url($value);
        if (! in_array(strtolower($parts['scheme'] ?? ''), ['https', 'http'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $value;
    }

    public static function video(?string $value): ?string
    {
        return self::web($value) && strtolower(parse_url($value, PHP_URL_SCHEME)) === 'https' ? $value : null;
    }
}
