<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UploadedImage
{
    public const PATH_PATTERN = '~^/uploads/([a-f0-9-]{36}\.(?:jpg|png|webp))$~D';

    public static function store(UploadedFile $upload, string $field): string
    {
        $file = $upload->getRealPath();
        $info = $file ? @getimagesize($file) : false;

        if (! in_array(strtolower($upload->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)
            || ! $info || $upload->getSize() > 5 * 1024 * 1024 || $info[0] * $info[1] > 16000000) {
            throw ValidationException::withMessages([$field => 'Choose a JPEG, PNG or WebP under 5 MB and 16 megapixels.']);
        }

        [$extension, $decode, $encode] = match ($info[2]) {
            IMAGETYPE_JPEG => ['jpg', 'imagecreatefromjpeg', fn ($image, $stream) => imagejpeg($image, $stream, 90)],
            IMAGETYPE_PNG => ['png', 'imagecreatefrompng', fn ($image, $stream) => imagepng($image, $stream, 6)],
            IMAGETYPE_WEBP => ['webp', 'imagecreatefromwebp', fn ($image, $stream) => imagewebp($image, $stream, 90)],
            default => [null, null, null],
        };

        $image = $decode ? @$decode($file) : false;
        if (! $image) {
            throw ValidationException::withMessages([$field => 'The file could not be decoded as a JPEG, PNG or WebP.']);
        }

        if ($extension !== 'jpg') {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }
        $name = Str::uuid().'.'.$extension;
        $stream = fopen('php://temp', 'w+b');
        try {
            if (! $encode($image, $stream)) {
                throw ValidationException::withMessages([$field => 'The image could not be encoded.']);
            }
            rewind($stream);
            if (! Storage::disk('uploads')->put($name, $stream)) {
                throw ValidationException::withMessages([$field => 'The image could not be stored.']);
            }
        } finally {
            fclose($stream);
        }

        return '/uploads/'.$name;
    }

    public static function paths(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_unique(array_merge([], ...array_map(self::paths(...), array_values($value)))));
        }

        return is_string($value) && preg_match(self::PATH_PATTERN, $value) ? [$value] : [];
    }
}
