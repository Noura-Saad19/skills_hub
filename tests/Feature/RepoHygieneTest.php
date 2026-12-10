<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The repository must not carry generated files.
 *
 * An earlier commit on this branch took six fixture images that a test wrote into
 * public/uploads with it. The tests now write into a temporary folder, and this
 * check keeps a generated upload out of the tree if one comes back.
 */
class RepoHygieneTest extends TestCase
{
    public function test_no_generated_upload_is_committed(): void
    {
        $stray = [];

        foreach (glob(public_path('uploads').'/*') as $path) {
            $name = basename($path);

            if (preg_match('/^[0-9a-f]{8}-[0-9a-f-]+\.(png|gif|jpe?g|webp)$/i', $name)) {
                $stray[] = $name;
            }
        }

        $this->assertSame([], $stray, 'generated uploads are committed: '.implode(', ', $stray));
    }
}
