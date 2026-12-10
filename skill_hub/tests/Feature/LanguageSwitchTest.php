<?php

namespace Tests\Feature;

use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    public function test_arabic_is_stored_in_the_session()
    {
        $this->get('/lang/set/ar')->assertSessionHas('lang', 'ar');
    }

    public function test_an_unknown_language_falls_back_to_english()
    {
        $this->get('/lang/set/xx')->assertSessionHas('lang', 'en');
    }
}
