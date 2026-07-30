<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database (admin, permissions, catalog, locations, content).
     */
    public function run(): void
    {
        $this->call([
            AdminAuthSeeder::class,
            PermissionSeeder::class,
        ]);

        User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'phone' => '50000000',
                'lang' => 'en',
                'is_active' => true,
                'is_verify' => true,
                'password' => bcrypt('password'),
            ]
        );

        $this->call([
            SettingSeeder::class,
            SocialLinkSeeder::class,
            BannerSeeder::class,
            BrandSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            PackageSeeder::class,
            GovernorateSeeder::class,
            CitySeeder::class,
            QuestionSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
