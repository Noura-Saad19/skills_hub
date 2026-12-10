<?php

namespace Tests\Unit;

use App\Http\Controllers\Web\CatController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class CatSearchNormaliseTest extends TestCase
{
    private function normalise(string $text): string
    {
        $method = new ReflectionMethod(CatController::class, 'normalise');
        $method->setAccessible(true);

        return $method->invoke(new CatController(), $text);
    }

    public function test_it_lowercases_latin_text()
    {
        $this->assertSame('alpha', $this->normalise('ALPHA'));
    }

    public function test_it_folds_hamza_forms_of_alef()
    {
        $this->assertSame($this->normalise('احمد'), $this->normalise('أحمد'));
        $this->assertSame($this->normalise('اسلام'), $this->normalise('إسلام'));
    }

    public function test_it_folds_taa_marbuta_and_alef_maqsura()
    {
        $this->assertSame($this->normalise('البرمجه'), $this->normalise('البرمجة'));
        $this->assertSame($this->normalise('على'), $this->normalise('علي'));
    }

    public function test_it_drops_tatweel()
    {
        $this->assertSame($this->normalise('مهارة'), $this->normalise('مهــارة'));
    }
}
