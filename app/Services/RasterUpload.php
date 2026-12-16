<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RasterUpload
{
    /**
     * The largest image the forms accept, in kilobytes.
     *
     * The validation rule and the sentence under the field both read this, so
     * the limit an admin is told about is the limit the server enforces.
     */
    public const MAX_KILOBYTES = 2048;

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
        $file->move(self::directory(), $name);
        return $name;
    }

    /**
     * The one folder uploaded images live in.
     */
    public static function directory(): string
    {
        return public_path('uploads');
    }

    /**
     * Remove one stored image.
     *
     * The name comes from a database column, so it is treated as a name and not
     * as a path: basename() keeps it inside the uploads folder whatever the row
     * says, and a file that is already gone is not an error, because the row can
     * outlive its file (a restored database, a half-finished upload).
     *
     * Both of those are the point. The old code asked File::exists() about
     * 'uploads/'.$name, a path relative to the process working directory, which
     * is the project root rather than public/. The check never found the file, so
     * the delete never happened and every replaced or removed image stayed on
     * disk.
     */
    public static function delete(?string $name): bool
    {
        $name = basename((string) $name);

        if ($name === '' || $name === '.' || $name === '..') {
            return false;
        }

        $path = self::directory().DIRECTORY_SEPARATOR.$name;

        if (! File::exists($path)) {
            return false;
        }

        return File::delete($path);
    }
}
