<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The two marks an admin can upload: the logo and the tab icon.
 *
 * They live in public/uploads/settings rather than in public/uploads, because
 * the demo reset deletes every file at the top of the uploads folder whose name
 * is a UUID, and a logo an admin uploaded should not disappear on the next reset
 * while the row that names it comes back from the seeder.
 *
 * The stored name is a UUID plus the extension the file's bytes justify, so two
 * uploads can never overwrite each other and a name from the browser never
 * becomes a path.
 */
class BrandUpload
{
    /**
     * The types each field accepts, by the mime type the upload actually is.
     *
     * A favicon may be an .ico, which browsers label inconsistently, so it is
     * accepted by extension as well as by the PNG it usually is.
     */
    private const LOGO_TYPES = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
    ];

    private const FAVICON_TYPES = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
        'image/svg+xml' => 'svg',
    ];

    public static function store(UploadedFile $file, string $field): string
    {
        $types = $field === 'favicon' ? self::FAVICON_TYPES : self::LOGO_TYPES;

        $extension = $types[$file->getMimeType()] ?? null;

        if ($extension === null && $field === 'favicon' && strtolower($file->getClientOriginalExtension()) === 'ico') {
            $extension = 'ico';
        }

        // the validation rules already refused anything else; this is the second
        // gate, for a file whose bytes and name disagree
        abort_if($extension === null, 422);

        $name = Str::uuid().'.'.$extension;

        $file->move(self::directory(), $name);

        return $name;
    }

    public static function delete(?string $name): void
    {
        if ($name === null || trim($name) === '') {
            return;
        }

        $path = self::directory().'/'.basename($name);

        if (File::isFile($path)) {
            File::delete($path);
        }
    }

    public static function directory(): string
    {
        $directory = public_path('uploads/settings');

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        return $directory;
    }
}
