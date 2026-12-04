<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndUsersSeeder::class);
        $this->call(CatalogSeeder::class);

        if (env('SEED_DEMO', true)) {
            $this->call(DemoSeeder::class);
        }
    }
}
