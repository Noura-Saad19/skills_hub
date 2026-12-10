<?php

namespace Tests\Feature;

use App\Services\RasterUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class RasterUploadTest extends TestCase
{
    public function test_raster_upload_has_unique_storage_names_and_detected_suffix(): void
    {
        $previous = public_path();
        $root = sys_get_temp_dir().'/skills-upload-'.Str::uuid();
        File::makeDirectory($root.'/uploads', 0700, true);
        $this->app->instance('path.public', $root);
        try {
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aGd0AAAAASUVORK5CYII=');
            $first = RasterUpload::store(UploadedFile::fake()->createWithContent('sample.png', $png));
            $second = RasterUpload::store(UploadedFile::fake()->createWithContent('sample.png', $png));
            $this->assertNotSame($first, $second);
            $this->assertStringEndsWith('.png', $first);
            $this->assertSame($png, file_get_contents($root.'/uploads/'.$first));
        } finally {
            $this->app->instance('path.public', $previous);
            File::deleteDirectory($root);
        }
    }
}
