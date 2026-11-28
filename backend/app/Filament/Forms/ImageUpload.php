<?php

namespace App\Filament\Forms;

use App\Support\UploadedImage;
use Filament\Forms\Components\FileUpload;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImageUpload
{
    public static function field(string $name): FileUpload
    {
        return FileUpload::make($name)->disk('uploads')->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
            ->preventFilePathTampering(allowFilePathUsing: function (FileUpload $component, string $file): bool {
                $segments = explode('.', $component->getStatePath());
                if (count($segments) !== 4 || $segments[3] !== 'path' || ! in_array($segments[1], ['images', 'gallery'], true)) {
                    return false;
                }
                $gallery = $component->getRecord()?->getOriginal($segments[1]) ?? [];

                return in_array($file, array_column($gallery, 'path'), true);
            })->fetchFileInformation(false)
            ->getUploadedFileUsing(fn (string $file) => [
                'name' => basename($file),
                'size' => 0,
                'type' => null,
                'url' => $file,
            ])
            ->saveUploadedFileUsing(fn (FileUpload $component, TemporaryUploadedFile $file) => UploadedImage::store($file, $component->getStatePath()));
    }
}
