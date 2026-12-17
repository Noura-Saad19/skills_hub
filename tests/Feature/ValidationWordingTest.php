<?php

namespace Tests\Feature;

use App\Models\Cat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * A validation message names a thing, not a database column.
 *
 * The image rule answered "The img must not be greater than 2048 kilobytes",
 * which names the column the file is stored in. The attribute names in the lang
 * files are what the sentence is built from, so they are held here.
 */
class ValidationWordingTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_the_size_message_names_the_image_and_not_the_column(): void
    {
        $admin = $this->makeUser('admin');
        $cat = Cat::create(['name' => json_encode(['en' => 'Web', 'ar' => 'ويب'])]);

        // 3 MB, over the 2 MB the rule accepts
        $tooBig = UploadedFile::fake()->image('big.png')->size(3072);

        $response = $this->actingAs($admin)->post('/dashboard/skills/store', [
            'name_en' => 'Typed Skill EN',
            'name_ar' => 'Typed Skill AR',
            'cat_id' => $cat->id,
            'img' => $tooBig,
        ]);

        $response->assertSessionHasErrors('img');
        $message = session('errors')->first('img');

        $this->assertStringContainsString('image', $message);
        $this->assertStringNotContainsString('img', $message);
        $this->assertStringContainsString('2048 kilobytes', $message);
    }

    public function test_the_arabic_size_message_names_the_image_too(): void
    {
        $message = __('validation.max.file', ['attribute' => __('validation.attributes.img', [], 'ar')], 'ar');

        $this->assertStringContainsString('الصورة', $message);
        $this->assertStringNotContainsString('img', $message);
    }
}
