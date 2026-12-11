<?php

namespace App\Console\Commands;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

class SeedDemo extends Command
{
    protected $signature = 'skills-hub:demo-seed';

    protected $description = 'Fill this installation with the demo content';

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.');

            return 1;
        }

        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        $this->info(sprintf(
            'Demo content in place: %d categories, %d skills, %d exams.',
            Cat::count(),
            Skill::count(),
            Exam::count()
        ));

        return 0;
    }
}
