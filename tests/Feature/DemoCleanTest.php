<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Skill;
use App\Support\DemoBaseline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The cleanup that keeps the demo looking the way it shipped.
 *
 * Two promises are tested here, and they pull in opposite directions: what a
 * visitor added has to go, and what the demo shipped with has to stay - the same
 * rows, the same ids, the same values, including the rows a visitor changed.
 */
class DemoCleanTest extends TestCase
{
    use RefreshDatabase, Support;

    /** @var string[] */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();

        // demo mode on before anything runs, so the scheduler in routes/console.php
        // is registered the way a demo installation registers it
        config(['demo.enabled' => true]);

        $this->makeSettings();
        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        DemoBaseline::capture();
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            File::delete($file);
        }

        parent::tearDown();
    }

    public function test_the_demos_own_rows_survive_a_clean(): void
    {
        $before = $this->counts();

        $this->artisan('skills-hub:demo-clean')->assertExitCode(0);

        $this->assertSame($before, $this->counts(), 'the seeded rows are the demo and must not be removed');

        // and they are the same rows, not rows deleted and written again with new
        // ids: a link a visitor has open still points at the same exam
        $this->assertTrue(DB::table('exams')->where('id', $before['first_exam'])->exists());
        $this->assertSame($before['cat_names'], DB::table('cats')->orderBy('id')->pluck('name')->all());
    }

    public function test_what_a_visitor_added_is_removed(): void
    {
        $before = $this->counts();

        $cat = Cat::create(['name' => json_encode(['en' => 'Visitor cat', 'ar' => 'تصنيف الزائر'])]);
        $skill = Skill::create([
            'cat_id' => DB::table('cats')->orderBy('id')->value('id'),
            'name' => json_encode(['en' => 'Visitor skill', 'ar' => 'مهارة الزائر']),
            'img' => 'demo/demo-skill.jpg',
        ]);
        DB::table('messages')->insert([
            'name' => 'Visitor', 'email' => 'visitor@example.test', 'subject' => 'Hello',
            'body' => 'A message a visitor wrote.', 'created_at' => now(), 'updated_at' => now(),
        ]);
        // an attempt that ended: it is a visitor's row, and its clock is not
        // running, so nothing stands in the cleanup's way
        DB::table('exam_user')->insert([
            'user_id' => DB::table('users')->orderBy('id')->value('id'),
            'exam_id' => DB::table('exams')->orderBy('id')->value('id'),
            'status' => 'closed', 'started_at' => now()->subHour(), 'attempts_used' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('skills-hub:demo-clean')->assertExitCode(0);

        $this->assertFalse(Cat::query()->whereKey($cat->id)->exists());
        $this->assertFalse(Skill::query()->whereKey($skill->id)->exists());
        $this->assertSame(0, DB::table('messages')->where('email', 'visitor@example.test')->count());
        $this->assertSame(0, DB::table('exam_user')->count());

        $after = $this->counts();

        $this->assertSame($before['cats'], $after['cats']);
        $this->assertSame($before['skills'], $after['skills']);
        $this->assertSame($before['messages'], $after['messages']);
        $this->assertSame($before['users'], $after['users'], 'the demo accounts are the demo');
    }

    public function test_a_row_a_visitor_changed_is_put_back(): void
    {
        $original = DB::table('settings')->orderBy('id')->value('email');

        $this->assertNotNull($original, 'the demo seeds a settings row');

        DB::table('settings')->update(['email' => 'visitor@example.test']);

        $this->artisan('skills-hub:demo-clean')->assertExitCode(0);

        $this->assertSame($original, DB::table('settings')->orderBy('id')->value('email'));
    }

    public function test_the_files_a_visitor_uploaded_go_and_the_pictures_the_site_ships_stay(): void
    {
        $uploads = public_path('uploads');
        $marks = public_path('uploads/settings');

        File::ensureDirectoryExists($uploads);
        File::ensureDirectoryExists($marks);

        $uploaded = $uploads.'/'.Str::uuid().'.jpg';
        $uploadedMark = $marks.'/'.Str::uuid().'.png';
        $shipped = $uploads.'/demo-test-shipped.jpg';
        $shippedMark = $marks.'/demo-test-shipped.png';

        foreach ([$uploaded, $uploadedMark, $shipped, $shippedMark] as $file) {
            File::put($file, 'test');
        }

        $this->files = [$uploaded, $uploadedMark, $shipped, $shippedMark];

        $this->artisan('skills-hub:demo-clean')->assertExitCode(0);

        $this->assertFalse(File::exists($uploaded), 'a uuid-named file at the top of uploads is a visitor upload');
        $this->assertFalse(File::exists($uploadedMark), 'and so is one in the settings folder');
        $this->assertTrue(File::exists($shipped), 'a hand-named picture is part of the demo');
        $this->assertTrue(File::exists($shippedMark));
    }

    public function test_a_logo_the_copy_names_survives_the_cleanup(): void
    {
        $marks = public_path('uploads/settings');
        File::ensureDirectoryExists($marks);

        // a logo uploaded by hand before the copy was taken: uuid-named, but it is
        // the demo's own picture and the settings row points at it
        $logo = Str::uuid().'.png';
        File::put($marks.'/'.$logo, 'test');
        $this->files = [$marks.'/'.$logo];

        DB::table('settings')->update(['logo' => $logo]);
        $this->artisan('skills-hub:demo-baseline', ['--fresh' => true])->assertExitCode(0);

        $this->artisan('skills-hub:demo-clean')->assertExitCode(0);

        $this->assertTrue(File::exists($marks.'/'.$logo), 'the file the copy names is part of the demo');
        $this->assertSame($logo, DB::table('settings')->orderBy('id')->value('logo'));
    }

    public function test_it_stands_aside_while_an_exam_is_still_running(): void
    {
        DB::table('exam_user')->insert([
            'user_id' => DB::table('users')->orderBy('id')->value('id'),
            'exam_id' => DB::table('exams')->orderBy('id')->value('id'),
            'status' => 'opened', 'started_at' => now(), 'attempts_used' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $cat = Cat::create(['name' => json_encode(['en' => 'Visitor cat', 'ar' => 'تصنيف الزائر'])]);

        $this->artisan('skills-hub:demo-clean')->assertExitCode(0);

        $this->assertTrue(Cat::query()->whereKey($cat->id)->exists(), 'nothing is removed while somebody is sitting an exam');
        $this->assertSame(1, DB::table('exam_user')->count());
    }

    public function test_it_refuses_without_a_copy_to_compare_against(): void
    {
        DB::table('demo_baseline')->delete();

        $counts = $this->counts();

        $this->artisan('skills-hub:demo-clean')->assertExitCode(1);

        $this->assertSame($counts, $this->counts(), 'nothing may be deleted when there is no copy');
    }

    public function test_it_refuses_when_demo_mode_is_off(): void
    {
        config(['demo.enabled' => false]);

        $counts = $this->counts();

        $this->artisan('skills-hub:demo-clean')->assertExitCode(1);

        $this->assertSame($counts, $this->counts());
    }

    public function test_the_copy_can_be_recorded_and_replaced(): void
    {
        $this->artisan('skills-hub:demo-baseline')->assertExitCode(0);

        $this->assertTrue(DemoBaseline::exists());

        $count = DB::table('demo_baseline')->count();

        // a second run without --fresh leaves the copy alone
        $this->artisan('skills-hub:demo-baseline')->assertExitCode(0);
        $this->assertSame($count, DB::table('demo_baseline')->count());

        // and with --fresh it records what is here now
        Cat::create(['name' => json_encode(['en' => 'Later cat', 'ar' => 'تصنيف لاحق'])]);

        $this->artisan('skills-hub:demo-baseline', ['--fresh' => true])->assertExitCode(0);
        $this->assertSame($count + 1, DB::table('demo_baseline')->count());
    }

    /**
     * A cleanup that stops halfway must leave the demo exactly as it found it: a
     * half-deleted demo is worse than a messy one, because nobody can tell what is
     * missing.
     */
    public function test_a_failure_halfway_through_puts_back_what_it_deleted(): void
    {
        $cat = Cat::create(['name' => json_encode(['en' => 'Visitor cat', 'ar' => 'تصنيف الزائر'])]);
        $skill = Skill::create([
            'cat_id' => DB::table('cats')->orderBy('id')->value('id'),
            'name' => json_encode(['en' => 'Visitor skill', 'ar' => 'مهارة الزائر']),
            'img' => 'demo/demo-skill.jpg',
        ]);

        $deletes = 0;

        DB::listen(function ($query) use (&$deletes) {
            if (! str_starts_with(strtolower(ltrim($query->sql)), 'delete from')) {
                return;
            }

            if (str_contains($query->sql, 'demo_baseline')) {
                return;
            }

            // the skill goes first, the category second, and the second one is
            // where the run dies
            if (++$deletes === 2) {
                throw new \RuntimeException('forced failure');
            }
        });

        try {
            $this->artisan('skills-hub:demo-clean');
            $this->fail('the cleanup was expected to fail');
        } catch (\RuntimeException $e) {
            $this->assertSame('forced failure', $e->getMessage());
        }

        $this->assertTrue(Skill::query()->whereKey($skill->id)->exists(), 'the row deleted before the failure came back');
        $this->assertTrue(Cat::query()->whereKey($cat->id)->exists());
    }

    /**
     * The reset rewrites every id, so a copy recorded before it would call every
     * seeded row a visitor's and delete the whole demo on the next cleanup. The
     * reset records its own copy, and this is what proves it.
     */
    public function test_the_reset_records_a_fresh_copy_so_the_cleanup_keeps_what_it_seeded(): void
    {
        $this->artisan('skills-hub:demo-reset')->assertExitCode(0);

        $afterReset = $this->counts();

        $this->artisan('skills-hub:demo-clean')->assertExitCode(0);

        $this->assertSame($afterReset, $this->counts(), 'a cleanup after a reset must keep everything the reset seeded');
    }

    public function test_the_cleanup_is_scheduled_hourly_and_the_reset_is_not_scheduled(): void
    {
        // the schedule is registered while the application boots, before a test
        // can turn demo mode on, so the route file is read again here against a
        // fresh schedule. That is the only way to see the entry a demo
        // installation gets.
        \Illuminate\Support\Facades\Facade::clearResolvedInstance(\Illuminate\Console\Scheduling\Schedule::class);
        $this->app->forgetInstance(\Illuminate\Console\Scheduling\Schedule::class);

        require base_path('routes/console.php');

        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());

        $clean = $events->first(fn ($event) => str_contains((string) $event->command, 'skills-hub:demo-clean'));
        $reset = $events->first(fn ($event) => str_contains((string) $event->command, 'skills-hub:demo-reset'));

        $this->assertNotNull($clean, 'the cleanup is on the schedule');
        $this->assertSame('0 * * * *', $clean->expression, 'once an hour, not on the ten-minute clock the reset kept');
        $this->assertNull($reset, 'the hard reset is a manual command now, not a scheduled one');
    }

    /**
     * @return array<string, mixed>
     */
    private function counts(): array
    {
        return [
            'cats' => DB::table('cats')->count(),
            'skills' => DB::table('skills')->count(),
            'exams' => DB::table('exams')->count(),
            'questions' => DB::table('questions')->count(),
            'users' => DB::table('users')->count(),
            'messages' => DB::table('messages')->count(),
            'first_exam' => DB::table('exams')->orderBy('id')->value('id'),
            'cat_names' => DB::table('cats')->orderBy('id')->pluck('name')->all(),
        ];
    }
}
