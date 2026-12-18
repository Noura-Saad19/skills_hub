<?php

namespace App\Console\Commands;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Carbon\Carbon;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use App\Services\DemoClock;
use App\Support\Site;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Put a demo installation back to its starting state.
 *
 * A demo is open to strangers, so by the end of a week it holds other people's
 * attempts, messages and uploads, and the two accounts may have had their
 * passwords changed. This command empties what a visitor can add, seeds the
 * sample content again, and deletes the pictures a visitor uploaded. Code, .env
 * and migrations are not touched, so it is safe to run from cron.
 *
 * Only files the application itself wrote are deleted. The uploader names every
 * file Str::uuid() plus its extension (app/Services/RasterUpload.php), so a name
 * that matches that pattern is a visitor's upload and nothing else. The pictures
 * this repository ships in public/uploads are named by hand, and they stay.
 */
class ResetDemo extends Command
{
    protected $signature = 'skills-hub:demo-reset';

    protected $description = 'Put the demo back: sample content, the two accounts, and no uploaded files';

    /**
     * Content, attempts and messages. Order does not matter because the foreign
     * key checks are off while they are emptied.
     */
    private const TABLES = [
        'exam_answers',
        'exam_user',
        'questions',
        'exams',
        'skills',
        'cats',
        // the answers belong to the messages, and they are deleted first: the
        // foreign key would cascade, but the checks are off while this runs, so
        // a reset that named only the messages left every answer behind
        'message_replies',
        'messages',
        // a notice points at a message or an exam this reset is about to delete,
        // so it goes with them: a bell that opens a page which no longer exists is
        // worse than a bell with nothing in it
        'notifications',
        'settings',
        'personal_access_tokens',
        'password_resets',
        'users',
    ];

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.');

            return 1;
        }

        // A visitor in the middle of an exam loses the attempt and the result
        // when the content under them is emptied. One run waits for the next
        // instead: the exam page says the demo resets, and an attempt that is
        // still running is the one thing a reset must not interrupt.
        $running = $this->runningAttempts();

        if ($running > 0) {
            $this->info(sprintf(
                'Demo reset skipped: %d exam attempt(s) are still running. The next run will do it.',
                $running
            ));

            return 0;
        }

        Schema::disableForeignKeyConstraints();

        // Emptying and re-seeding are one transaction, so no visitor can see the
        // content half-rebuilt: an exam with no questions is what a page load
        // during a reset used to find, and an attempt graded against it came back
        // as an error. DELETE rather than TRUNCATE, because TRUNCATE commits
        // implicitly and would end the transaction it is meant to be part of.
        try {
            DB::transaction(function () {
                foreach (self::TABLES as $table) {
                    DB::table($table)->delete();
                }

                // the accounts come back from the same seeder, with the passwords
                // and roles from config/demo.php, so a changed password cannot
                // lock it
                $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

                // An answer whose message is gone is not a conversation, and it
                // is how a visitor ended up reading somebody else's answers on
                // their own message: the row survived the reset and the message
                // id it named came round again. Nothing legitimately creates one,
                // so this sweep is a repair rather than a rule.
                DB::table('message_replies')
                    ->whereNotIn('message_id', DB::table('messages')->select('id'))
                    ->delete();
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // the identity the settings row carries was just replaced, and every page
        // reads it through this cache
        Site::flush();

        $files = $this->clearUploads();

        // the banner counts down to the next reset, and it counts from a real
        // one: the time this command finished, not a guess at the cron phase
        Cache::forever(DemoClock::LAST_RESET_KEY, now()->toIso8601String());

        $this->info(sprintf(
            'Demo reset: %d categories, %d skills, %d exams, %d uploaded files removed.',
            Cat::count(),
            Skill::count(),
            Exam::count(),
            $files
        ));

        return 0;
    }

    /**
     * The attempts that are still running, each against its own exam's clock.
     *
     * An attempt whose time has run out is not running: the app settles it the
     * next time its owner opens the exam page, so an abandoned one cannot hold
     * the demo back for good.
     */
    private function runningAttempts(): int
    {
        return DB::table('exam_user')
            ->join('exams', 'exams.id', '=', 'exam_user.exam_id')
            ->where('exam_user.status', 'opened')
            ->whereNotNull('exam_user.started_at')
            ->select('exam_user.started_at', 'exams.duration_mins')
            ->get()
            ->filter(fn ($row) => Carbon::parse($row->started_at)
                ->addMinutes((int) $row->duration_mins)
                ->isFuture())
            ->count();
    }

    /**
     * The name the uploader gives every file it saves: a UUID and an extension.
     */
    private const UPLOADED_NAME = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.[a-z0-9]+$/i';

    /**
     * Delete the files a visitor uploaded, and nothing else.
     *
     * The check is on the name, not on the folder: public/uploads also holds the
     * pictures this repository ships, in the root and in exams/, skills/ and
     * demo/, and those must survive every run.
     */
    private function clearUploads(): int
    {
        $root = public_path('uploads');

        if (! File::isDirectory($root)) {
            return 0;
        }

        $removed = 0;

        // the top of the folder, and the one subfolder the settings page writes
        // to: a logo an admin uploaded is a visitor's upload too, and the row
        // that names it comes back from the seeder
        $folders = [$root, $root.'/settings'];

        foreach ($folders as $folder) {
            if (! File::isDirectory($folder)) {
                continue;
            }

            foreach (File::files($folder) as $file) {
                if (! preg_match(self::UPLOADED_NAME, $file->getFilename())) {
                    continue;
                }

                File::delete($file->getPathname());
                $removed++;
            }
        }

        return $removed;
    }
}
