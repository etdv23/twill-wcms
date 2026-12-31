<?php

namespace Etdv\Wcms\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Keep model events enabled: Twill uses them to store slugs and place nested entries.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PostSeeder::class,
            PageSeeder::class,
            MenuSeeder::class,
        ]);
    }
}
