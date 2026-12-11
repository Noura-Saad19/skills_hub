<?php

namespace App\Console\Commands;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Put a demo installation back to its starting state.
 *
 * A demo is open to strangers, so by the end of a week it holds other people's
 * attempts, messages and uploads, and the two accounts may have had their
 * passwords changed. This command empties what a visitor can add, seeds the
 * sample content again, and drops every uploaded file except the pictures that
 * ship with the demo. Code, .env and migrations are not touched, so it is safe
 * to run from cron.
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
        'messages',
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

        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();

        // the accounts come back from the same seeder, with the passwords and
        // roles from config/demo.php, so a changed password cannot lock it
        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        $files = $this->clearUploads();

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
     * Delete everything under public/uploads except the pictures the demo ships
     * with, which are tracked in the repository.
     */
    private function clearUploads(): int
    {
        $root = public_path('uploads');
        $removed = 0;

        if (! File::isDirectory($root)) {
            return 0;
        }

        foreach (File::directories($root) as $directory) {
            if (basename($directory) === 'demo') {
                continue;
            }

            $removed += count(File::allFiles($directory));
            File::deleteDirectory($directory);
        }

        foreach (File::files($root) as $file) {
            if ($file->getFilename() === '.htaccess') {
                continue;
            }

            File::delete($file->getPathname());
            $removed++;
        }

        return $removed;
    }
}
