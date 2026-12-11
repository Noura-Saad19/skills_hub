<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * The local fixtures.
 *
 * The dataset itself lives in DemoSeeder, so the local fixtures and a demo
 * installation cannot drift apart. This class keeps the local-only guard.
 */
class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('LocalDemoSeeder runs only in the local environment. Use a dedicated local database.');
        }

        $this->call(DemoSeeder::class);
    }
}
