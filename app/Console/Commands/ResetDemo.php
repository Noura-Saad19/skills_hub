<?php

namespace App\Console\Commands;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use App\Services\DemoClock;
use App\Services\ExamAttempts;
use App\Support\DemoBaseline;
use App\Support\DemoUploads;
use App\Support\Site;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
 * Only files the application itself wrote are deleted; DemoUploads holds that
 * rule, and both this command and the cleanup use it, so the two cannot drift.
 *
 * This is the manual recovery path now: the scheduled job is the cleanup
 * (`skills-hub:demo-clean`), which takes back what visitors added without
 * changing an id. This one stays for a demo that has drifted badly, and its last
 * step records a fresh copy of what it seeded, so the cleanup that follows it has
 * something true to compare against.
 */
class ResetDemo extends Command
{
    protected $signature = 'skills-hub:demo-reset';

    protected $description = 'Put the demo back: sample content, the two accounts, and no uploaded files';

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.');

            return 1;
        }

        // A visitor in the middle of an exam loses the attempt and the result
        // when the content under them is emptied. One run waits for the next
        // instead: the exam page says the demo is put right on a clock, and an
        // attempt that is still running is the one thing neither command may
        // interrupt.
        $running = ExamAttempts::runningCount();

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
                // the same list the cleanup compares against, in one place, so
                // the two commands can never empty different sets of tables
                foreach (DemoBaseline::TABLES as $table) {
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

                // The demo has just been written from nothing, so what is here
                // now is what the demo is: record it, or the cleanup that runs
                // between resets would treat every seeded row as a visitor's and
                // delete it. Inside the same transaction, so a cleanup landing
                // between the commit and the recording cannot see the old copy
                // beside the new rows.
                DemoBaseline::capture();
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // the identity the settings row carries was just replaced, and every page
        // reads it through this cache
        Site::flush();

        $files = DemoUploads::clear();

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
}
