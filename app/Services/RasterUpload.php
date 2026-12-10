<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RasterUpload
{
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public static function store(UploadedFile $file): string
    {
        $extension = self::EXTENSIONS[$file->getMimeType()] ?? null;
        if ($extension === null) {
            throw ValidationException::withMessages(['img' => __('validation.image', ['attribute' => 'img'])]);
        }

        $name = Str::uuid().'.'.$extension;
        $file->move(public_path('uploads'), $name);
        return $name;
    }
}
