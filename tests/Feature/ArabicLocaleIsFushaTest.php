<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Arabic in the app is Modern Standard Arabic, not the Egyptian dialect.
 *
 * The dialect keeps coming back through the places that are easy to miss: the
 * short strings a page shows on its own, an error message, a comment copied
 * into a translation. So the check is a test rather than a habit.
 */
class ArabicLocaleIsFushaTest extends TestCase
{
    use RefreshDatabase, Support;

    /**
     * Words that only the dialect uses. Each one is matched as a whole word, so
     * a longer word that happens to contain the same letters is left alone.
     */
    private const DIALECT_WORDS = [
        'مش', 'لسه', 'لسة', 'كده', 'كدة', 'عايز', 'عايزة', 'عاوز', 'عاوزة',
        'ايه', 'إيه', 'ازاي', 'إزاي', 'ليه', 'فين', 'ده', 'دي', 'دول',
        'بص', 'بصي', 'خلي', 'خليك', 'حاجة', 'حاجات', 'شوية', 'كويس', 'كويسة',
        'أوي', 'برضه', 'برضو', 'مفيش', 'بتاع', 'بتاعة', 'اللي', 'دلوقتي',
        'دلوقت', 'امتى', 'إمتى', 'عشان', 'علشان', 'خلاص', 'أهو', 'أهي', 'كام', 'بقى',
    ];

    /** The app has no mobile app, so its Arabic never mentions a phone. */
    private const PHONE_WORDS = ['هاتف', 'الهاتف', 'موبايل', 'الموبايل', 'جوال', 'الجوال'];

    public function test_the_arabic_lang_files_hold_no_egyptian_words(): void
    {
        $files = glob(resource_path('lang/ar/*.php'));
        $this->assertNotEmpty($files, 'the Arabic lang files are there to check');

        $offenders = [];
        foreach ($files as $file) {
            foreach ($this->flatStrings(require $file) as $key => $text) {
                foreach (self::DIALECT_WORDS as $word) {
                    if ($this->hasWord($text, $word)) {
                        $offenders[] = basename($file).' '.$key.' -> '.$word;
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "Egyptian dialect words in the Arabic lang files:\n".implode("\n", $offenders));
    }

    public function test_the_arabic_text_never_mentions_a_phone_the_app_does_not_have(): void
    {
        $offenders = [];
        foreach (glob(resource_path('lang/ar/*.php')) as $file) {
            foreach ($this->flatStrings(require $file) as $key => $text) {
                foreach (self::PHONE_WORDS as $word) {
                    if ($this->hasWord($text, $word)) {
                        $offenders[] = basename($file).' '.$key.' -> '.$word;
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "The Arabic text mentions a phone:\n".implode("\n", $offenders));
    }

    public function test_the_token_card_keeps_the_owner_wording_on_both_profile_pages(): void
    {
        $web = require resource_path('lang/ar/web.php');
        $admin = require resource_path('lang/ar/admin.php');

        // her wording: the same sentence on the student profile and the admin one
        $this->assertSame($web['apiTokensHint'], $admin['apiTokensHint']);
        $this->assertStringContainsString('رمز الدخول (Token)', $web['apiTokensHint']);
        $this->assertStringContainsString('Postman', $web['apiTokensHint']);
        $this->assertStringContainsString('جلستك الحالية في هذا المتصفح فتبقى مفتوحة', $web['apiTokensHint']);
        $this->assertStringStartsWith('{0} لا توجد رموز دخول نشطة.', $web['apiTokensCount']);
        $this->assertSame($web['apiTokensCount'], $admin['apiTokensCount']);
    }

    public function test_the_student_profile_shows_her_wording_when_no_token_is_live(): void
    {
        $student = $this->makeUser('student');

        $page = $this->withSession(['lang' => 'ar'])->actingAs($student)->get('/profile')->assertOk();

        $page->assertSee('لا توجد رموز دخول نشطة.');
        $page->assertSee('رمز الدخول (Token) يسمح لأداة مثل Postman بالدخول إلى حسابك', false);
    }

    public function test_the_admin_profile_shows_the_same_sentence(): void
    {
        $admin = $this->makeUser('admin');

        $page = $this->withSession(['lang' => 'ar'])->actingAs($admin)->get('/dashboard/profile')->assertOk();

        $page->assertSee('لا توجد رموز دخول نشطة.');
        $page->assertSee('أما جلستك الحالية في هذا المتصفح فتبقى مفتوحة.', false);
    }

    /**
     * Every string in a lang file, with its dot path, so a failure names the key
     * that has to change.
     */
    private function flatStrings(array $node, string $prefix = ''): array
    {
        $flat = [];
        foreach ($node as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value)) {
                $flat += $this->flatStrings($value, $path);
                continue;
            }
            $flat[$path] = (string) $value;
        }

        return $flat;
    }

    private function hasWord(string $text, string $word): bool
    {
        return (bool) preg_match('/(?<![\p{L}\p{N}_])'.preg_quote($word, '/').'(?![\p{L}\p{N}_])/u', $text);
    }
}
