<?php

namespace App\Console\Commands;

use App\Services\DemoClock;
use App\Services\ExamAttempts;
use App\Support\DemoBaseline;
use App\Support\DemoUploads;
use App\Support\Site;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Take back what visitors added, and leave the demo exactly as it shipped.
 *
 * The hard reset (`skills-hub:demo-reset`) empties the database and seeds it
 * again: every id changes, every open session dies and every "3 days ago" becomes
 * "0 seconds ago". This is the other half of that pair, for a demo that should
 * keep looking the same all week. It removes the rows that are not in the recorded
 * copy, writes the copy back over the rows a visitor changed, and deletes the
 * files a visitor uploaded - then says nothing else and touches nothing else.
 *
 * Safe to run while the site is live: the rows go in one transaction with the
 * foreign key checks off, so a failure rolls the whole thing back rather than
 * leaving the demo half cleaned. The files go after the commit, because a file
 * cannot be rolled back and deleting one for a row that survives the rollback
 * would leave a picture the database still points at.
 */
class CleanDemo extends Command
{
    protected $signature = 'skills-hub:demo-clean';

    protected $description = 'Remove what visitors added to the demo and put back what they changed';

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.');

            return 1;
        }

        // No copy means nothing to compare against, and an empty copy would make
        // every row a visitor's: the site would be emptied. Refuse outright.
        if (! DemoBaseline::exists()) {
            $this->error('No copy of the demo has been recorded, so there is nothing to compare against. Run skills-hub:demo-baseline first.');

            return 1;
        }

        // A visitor sitting an exam owns an attempt row the cleanup would delete,
        // so one run stands aside for the next, exactly as the reset does: an
        // attempt that is still running is the one thing neither of them may
        // interrupt.
        $running = ExamAttempts::runningCount();

        if ($running > 0) {
            $this->info(sprintf(
                'Demo cleanup skipped: %d exam attempt(s) are still running. The next run will do it.',
                $running
            ));

            return 0;
        }

        $result = DemoBaseline::clean();

        // every page reads the settings row through this cache, and the copy has
        // just written it back
        Site::flush();

        // the logo and the tab icon the copy names are part of the demo, even
        // though the uploader gave them a uuid name
        $settings = DemoBaseline::recorded('settings');
        $files = DemoUploads::clear([
            (string) ($settings['logo'] ?? ''),
            (string) ($settings['favicon'] ?? ''),
        ]);

        // the banner counts down to the next run, and it counts from a real one:
        // the time this command finished, not a guess at the clock
        Cache::forever(DemoClock::LAST_RESET_KEY, now()->toIso8601String());

        $this->info(sprintf(
            'Demo cleaned: %d rows removed, %d put back, %d left as they were, %d uploaded files removed.',
            $result['deleted'],
            $result['restored'],
            $result['kept'],
            $files
        ));

        return 0;
    }
}
