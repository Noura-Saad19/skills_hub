<?php

namespace App\Support;

/**
 * A URL for one of the site's own files, carrying the file's modification time.
 *
 * A stylesheet or a script is fetched by name, and a browser that already holds
 * that name may keep it: the deploy writes new bytes, the reader's browser keeps
 * the old copy, and the page is drawn with one half from each. Adding the file's
 * own timestamp to the URL makes a changed file a different URL, so the next page
 * load fetches it. The file that did not change keeps its version and stays
 * cached.
 */
class Asset
{
    /**
     * The path as a versioned URL, relative to the public directory.
     *
     * A file that is not there is returned as a plain URL: a missing file is a
     * different problem, and inventing a version for it would hide it.
     */
    public static function url(string $path): string
    {
        $file = public_path($path);
        $version = is_file($file) ? filemtime($file) : false;

        $url = asset($path);

        return $version ? $url.'?v='.$version : $url;
    }
}
