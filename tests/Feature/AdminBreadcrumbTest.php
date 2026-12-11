<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Home crumb on an admin page has to lead back to the dashboard. A bare "#"
 * looks like a link and swallows the tap: the visitor stays on the page they
 * are already on, which is what a reader reports as "the link does not work".
 */
class AdminBreadcrumbTest extends TestCase
{
    use RefreshDatabase, Support;

    private function exam(): Exam
    {
        $cat = Cat::create(['name' => json_encode(['en' => 'Sample cat', 'ar' => 'تصنيف'])]);
        $skill = Skill::create([
            'cat_id' => $cat->id,
            'name' => json_encode(['en' => 'Sample skill', 'ar' => 'مهارة']),
            'img' => 'x.png',
        ]);

        return Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Sample exam', 'ar' => 'امتحان']),
            'desc' => json_encode(['en' => 'Sample desc', 'ar' => 'وصف']),
            'img' => 'x.png',
            'question_no' => 2,
            'difficulty' => 2,
            'duration_mins' => 10,
        ]);
    }

    /** The pages whose breadcrumb was written by hand, by label. */
    private function pages(Exam $exam, int $studentId): array
    {
        return [
            'students index' => '/dashboard/students',
            'student scores' => '/dashboard/students/show-scores/' . $studentId,
            'exam show' => '/dashboard/exams/show/' . $exam->id,
            'exam questions' => '/dashboard/exams/show-questions/' . $exam->id,
        ];
    }

    private function breadcrumb(string $body): string
    {
        preg_match('/<ol class="breadcrumb[^"]*">(.*?)<\/ol>/s', $body, $matches);

        return $matches[1] ?? '';
    }

    private function assertHomeCrumbLeadsToDashboard(string $label, string $body): void
    {
        $crumb = $this->breadcrumb($body);

        $this->assertNotSame('', $crumb, $label . ' has no breadcrumb');
        $this->assertStringContainsString(
            'href="' . url('dashboard') . '"',
            $crumb,
            $label . ' Home crumb does not lead to the dashboard'
        );
        $this->assertStringNotContainsString(
            'href="#"',
            $crumb,
            $label . ' has a breadcrumb link that goes nowhere'
        );
    }

    public function test_every_admin_breadcrumb_leads_home()
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        $exam = $this->exam();

        foreach ($this->pages($exam, $student->id) as $label => $url) {
            $body = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            $this->assertHomeCrumbLeadsToDashboard($label, $body);
        }
    }

    public function test_the_home_crumb_leads_home_in_arabic_too()
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');

        foreach (['/dashboard/students', '/dashboard/students/show-scores/' . $student->id] as $url) {
            $body = $this->actingAs($admin)
                ->withSession(['lang' => 'ar'])
                ->get($url)
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('dir="rtl"', $body);
            $this->assertHomeCrumbLeadsToDashboard($url, $body);
        }
    }
}
