<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * The pictures a visitor uploaded, told apart from the ones the site ships.
 *
 * Both the reset and the cleanup have to delete one and keep the other, so the
 * rule lives here once. It is the name, not the folder: the uploader gives every
 * file it saves a uuid and an extension (App\Services\RasterUpload for content,
 * App\Services\BrandUpload for the logo and the tab icon), while the pictures in
 * this repository are named by hand. A name that matches the pattern is a
 * visitor's upload and nothing else.
 *
 * Two folders are written to at runtime: public/uploads, which the pages serve,
 * and public/uploads/settings, which holds the two marks. Only their top level is
 * looked at, so the committed folders under uploads (demo, exams, skills) are
 * never walked and can never be touched by a mistake in this pattern.
 */
class DemoUploads
{
    /**
     * The name the uploaders give every file they save: a uuid and an extension.
     */
    private const UPLOADED_NAME = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.[a-z0-9]+$/i';

    /**
     * The folders the application writes an upload into, relative to public/.
     */
    private const FOLDERS = ['uploads', 'uploads/settings'];

    /**
     * Delete the files a visitor uploaded, and nothing else.
     *
     * @param  string[]  $keep  the file names the demo itself points at, which
     *                          stay even though they carry a uuid name
     * @return int the number of files removed
     */
    public static function clear(array $keep = []): int
    {
        $keep = array_values(array_filter(array_map(
            fn ($name) => basename((string) $name),
            $keep
        )));

        $removed = 0;

        foreach (self::FOLDERS as $folder) {
            $root = public_path($folder);

            if (! File::isDirectory($root)) {
                continue;
            }

            foreach (File::files($root) as $file) {
                if (! preg_match(self::UPLOADED_NAME, $file->getFilename())) {
                    continue;
                }

                if (in_array($file->getFilename(), $keep, true)) {
                    continue;
                }

                File::delete($file->getPathname());
                $removed++;
            }
        }

        return $removed;
    }
}
