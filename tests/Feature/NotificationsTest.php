<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Message;
use App\Models\Skill;
use App\Models\User;
use App\Notifications\ExamPublished;
use App\Notifications\MessageAnswered;
use App\Notifications\MessageStillUnanswered;
use App\Support\NotificationAudience;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The bell, and the notices behind it.
 *
 * Two rules are what these tests are for. A notice is written when the thing it
 * describes has happened, and only then. And a reader sees their own notices and
 * nobody else's — the panel, the feed and the page all start from the signed-in
 * reader's relation, so there is no address that reaches another account's list.
 */
class NotificationsTest extends TestCase
{
    use RefreshDatabase, Support;

    private function exam(): Exam
    {
        $cat = Cat::create(['name' => json_encode(['en' => 'Cat', 'ar' => 'تصنيف'])]);
        $skill = Skill::create([
            'name' => json_encode(['en' => 'Skill', 'ar' => 'مهارة']),
            'cat_id' => $cat->id,
            'img' => 'demo.png',
        ]);

        return Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Exam', 'ar' => 'اختبار']),
            'desc' => json_encode(['en' => 'd', 'ar' => 'و']),
            'img' => 'demo-exam.png',
            'question_no' => 1,
            'difficulty' => 1,
            'duration_mins' => 10,
            'attempts_allowed' => 1,
            'is_published' => 1,
        ]);
    }

    public function test_a_new_exam_is_written_to_every_verified_student_and_to_nobody_else(): void
    {
        Notification::fake();
        $this->makeSettings();

        $verified = $this->makeUser('student');
        $unverified = $this->makeUser('student', false);
        $admin = $this->makeUser('admin');
        $exam = $this->exam();

        NotificationAudience::send(NotificationAudience::students(), new ExamPublished($exam));

        Notification::assertSentTo($verified, ExamPublished::class);
        Notification::assertNotSentTo($unverified, ExamPublished::class);
        Notification::assertNotSentTo($admin, ExamPublished::class);
    }

    public function test_a_support_answer_is_written_only_to_the_account_that_wrote_the_message(): void
    {
        Notification::fake();
        $this->makeSettings();

        $owner = $this->makeUser('student');
        $other = $this->makeUser('student');

        $message = Message::create([
            'user_id' => $owner->id,
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'subject' => 'Hello',
            'body' => 'A question.',
        ]);

        NotificationAudience::send(User::find($message->user_id), new MessageAnswered($message));

        Notification::assertSentTo($owner, MessageAnswered::class);
        Notification::assertNotSentTo($other, MessageAnswered::class);

        // a message from a visitor who never signed in has no account to tell
        $anonymous = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'body' => 'No account.',
        ]);

        $this->assertNull($anonymous->user_id);
    }

    public function test_the_reminder_for_an_unanswered_message_is_written_once(): void
    {
        Notification::fake();
        $this->makeSettings();

        $admin = $this->makeUser('admin');

        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'Still waiting',
            'body' => 'A question.',
        ]);
        $message->forceFill(['created_at' => now()->subDays(2)])->save();

        Artisan::call('skills-hub:notify-unanswered');
        Artisan::call('skills-hub:notify-unanswered');

        Notification::assertSentToTimes($admin, MessageStillUnanswered::class, 1);
        $this->assertNotNull($message->fresh()->reminded_at);
    }

    /**
     * The reminder is a clock, so something has to look at the clock. Without a
     * schedule the command exists and never runs, which is the quiet way a feature
     * is never there.
     */
    public function test_the_reminder_is_scheduled_every_ten_minutes(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());

        $reminder = $events->first(function ($event) {
            return str_contains((string) $event->command, 'skills-hub:notify-unanswered');
        });

        $this->assertNotNull($reminder, 'the reminder is on the schedule');
        $this->assertSame('*/10 * * * *', $reminder->expression, 'it runs at the cadence the host already keeps');
    }

    public function test_a_message_younger_than_the_threshold_is_left_alone(): void
    {
        Notification::fake();
        $this->makeSettings();

        $admin = $this->makeUser('admin');

        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'Fresh',
            'body' => 'A question.',
        ]);
        $message->forceFill(['created_at' => now()->subHours(23)])->save();

        Artisan::call('skills-hub:notify-unanswered');

        Notification::assertNotSentTo($admin, MessageStillUnanswered::class);
        $this->assertNull($message->fresh()->reminded_at);

        // the same message, an hour later, is worth one
        $message->forceFill(['created_at' => now()->subHours(25)])->save();

        Artisan::call('skills-hub:notify-unanswered');

        Notification::assertSentTo($admin, MessageStillUnanswered::class);
        $this->assertNotNull($message->fresh()->reminded_at);
    }

    public function test_the_threshold_is_the_site_s_setting(): void
    {
        Notification::fake();
        $this->makeSettings();
        config(['reminders.unanswered_hours' => 2]);

        $admin = $this->makeUser('admin');

        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'body' => 'A question.',
        ]);
        $message->forceFill(['created_at' => now()->subHours(3)])->save();

        Artisan::call('skills-hub:notify-unanswered');

        Notification::assertSentTo($admin, MessageStillUnanswered::class);

        // and the option still overrides it for a single run
        Notification::fake();
        $other = Message::create([
            'name' => 'Visitor',
            'email' => 'second@example.test',
            'body' => 'Another question.',
        ]);
        $other->forceFill(['created_at' => now()->subHours(5)])->save();

        Artisan::call('skills-hub:notify-unanswered', ['--hours' => 6]);

        Notification::assertNotSentTo($admin, MessageStillUnanswered::class);
    }

    public function test_an_answered_message_is_never_reminded(): void
    {
        Notification::fake();
        $this->makeSettings();

        $admin = $this->makeUser('admin');

        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'body' => 'A question.',
        ]);
        $message->forceFill(['created_at' => now()->subDays(2), 'answered_at' => now()->subDay()])->save();

        Artisan::call('skills-hub:notify-unanswered');

        Notification::assertNotSentTo($admin, MessageStillUnanswered::class);
    }

    public function test_a_student_reads_their_own_feed_and_the_number_is_theirs(): void
    {
        $this->makeSettings();
        $exam = $this->exam();

        $mine = $this->makeUser('student');
        $theirs = $this->makeUser('student');

        NotificationAudience::send($mine, new ExamPublished($exam));
        NotificationAudience::send($theirs, new ExamPublished($exam));
        NotificationAudience::send($theirs, new ExamPublished($exam));

        $feed = $this->actingAs($mine)->getJson('/notifications/feed')->assertOk()->json();

        $this->assertSame(1, $feed['unread']);
        $this->assertStringContainsString(__('web.notifications'), $this->actingAs($mine)->get('/notifications')->getContent());
    }

    public function test_one_students_notice_cannot_be_opened_by_another(): void
    {
        $this->makeSettings();
        $exam = $this->exam();

        $mine = $this->makeUser('student');
        $theirs = $this->makeUser('student');

        NotificationAudience::send($mine, new ExamPublished($exam));
        $id = $mine->notifications()->first()->id;

        // the owner opens it and it is marked read
        $this->actingAs($mine)->get('/notifications/open/'.$id)->assertRedirect(url('exams/show/'.$exam->id));
        $this->assertNotNull($mine->notifications()->first()->read_at);

        // somebody else's id is not a door
        $this->actingAs($theirs)->get('/notifications/open/'.$id)->assertNotFound();
    }

    public function test_marking_all_read_clears_the_count(): void
    {
        $this->makeSettings();
        $exam = $this->exam();
        $student = $this->makeUser('student');

        NotificationAudience::send($student, new ExamPublished($exam));
        NotificationAudience::send($student, new ExamPublished($exam));

        $this->actingAs($student)->post('/notifications/read-all')->assertRedirect();

        $this->assertSame(0, $student->unreadNotifications()->count());
    }

    public function test_the_bell_is_drawn_for_a_reader_and_not_for_a_guest(): void
    {
        $this->makeSettings();
        $student = $this->makeUser('student');

        $this->get('/')->assertDontSee('data-notification-menu', false);
        $this->actingAs($student)->get('/')->assertSee('data-notification-menu', false);
    }

    /**
     * The badge exists only when it has a number.
     *
     * A hidden span is still drawn by any rule that gives it a box, and that is
     * what left an empty orange stub beside the bell: the reader's browser held
     * an older stylesheet and the markup relied on the new one to hide it. An
     * element that is not rendered cannot be drawn, so the page renders it only
     * when the reader has something unread, and the script adds and removes it
     * from there.
     */
    public function test_the_badge_is_drawn_only_when_there_is_a_number(): void
    {
        $this->makeSettings();
        $exam = $this->exam();
        $student = $this->makeUser('student');

        $this->actingAs($student)->get('/')
            ->assertOk()
            ->assertDontSee('data-notification-count', false);

        NotificationAudience::send($student, new ExamPublished($exam));

        $page = $this->actingAs($student)->get('/')->assertOk();
        $page->assertSee('data-notification-count', false);
        $page->assertSee('notification-bell__count', false);

        // the number itself, inside the badge, and not only its aria label
        $this->assertMatchesRegularExpression(
            '/notification-bell__count" data-notification-count>\s*1\s*</',
            $page->getContent()
        );
    }

    public function test_a_badge_never_promises_more_than_nine(): void
    {
        $this->makeSettings();
        $exam = $this->exam();
        $student = $this->makeUser('student');

        for ($i = 0; $i < 11; $i++) {
            NotificationAudience::send($student, new ExamPublished($exam));
        }

        $this->actingAs($student)->get('/')->assertOk()->assertSee('9+', false);
    }

    public function test_the_bell_carries_no_navigation_underline(): void
    {
        // the theme draws a 2px brand bar under every nav link on hover and focus,
        // which turned the pressed bell into a stray dash
        $css = file_get_contents(public_path('css/notifications.css'));

        // the selector has to outrank the theme's own `.main-menu li a:after`, or
        // the bar is still drawn and the rule is decoration
        $this->assertMatchesRegularExpression(
            '/#header #nav \.notification-bell:before,[^{]*\{[^}]*display:\s*none;/',
            $css
        );
    }

    public function test_the_bell_stands_apart_from_the_menu_words(): void
    {
        $css = file_get_contents(public_path('css/notifications.css'));

        $this->assertStringContainsString('#header #nav .notification-nav-item', $css);
        $this->assertStringContainsString('border-inline-start', $css, 'the rule sits on the correct side when the header flips');
    }

    public function test_the_public_header_keeps_the_bell_beside_the_menu_button_on_a_phone(): void
    {
        $this->makeSettings();
        $student = $this->makeUser('student');

        $page = $this->actingAs($student)->get('/')->assertOk();

        // two copies: one in the menu, one beside the button that opens it
        $this->assertSame(2, substr_count($page->getContent(), 'data-notification-menu'));
        $page->assertSee('header-bell-mobile', false);
    }

    public function test_the_bell_s_own_files_carry_a_version_so_a_deploy_reaches_the_browser(): void
    {
        $this->makeSettings();
        $student = $this->makeUser('student');

        $html = $this->actingAs($student)->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/css\/notifications\.css\?v=\d+/', $html);
        $this->assertMatchesRegularExpression('/js\/notification-menu\.js\?v=\d+/', $html);

        // the dashboard header too
        $admin = $this->makeUser('admin');
        $dashboard = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/css\/notifications\.css\?v=\d+/', $dashboard);
        $this->assertMatchesRegularExpression('/js\/notification-menu\.js\?v=\d+/', $dashboard);
    }

    public function test_the_version_changes_when_the_file_changes(): void
    {
        $file = public_path('css/notifications.css');
        $before = \App\Support\Asset::url('css/notifications.css');

        $this->assertStringContainsString('?v='.(string) filemtime($file), $before);

        // a file that is not there is left unversioned rather than given a made-up one
        $this->assertStringNotContainsString('?v=', \App\Support\Asset::url('css/not-a-real-file.css'));
    }

    public function test_the_dashboard_has_its_own_bell_and_page(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');
        $exam = $this->exam();

        NotificationAudience::send($admin, new ExamPublished($exam));

        $this->actingAs($admin)->get('/dashboard')->assertSee('data-notification-menu', false);
        $this->actingAs($admin)->get('/dashboard/notifications')->assertOk()->assertSee('All notifications');
        $this->actingAs($admin)->getJson('/dashboard/notifications/feed')->assertOk()->assertJson(['unread' => 1]);
    }
}
