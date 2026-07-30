<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class OAuthClientSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminAuthSeeder::class);
    }
}
