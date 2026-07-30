<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Laravel\Passport\Client;

class AdminAuthSeeder extends Seeder
{
    public const ADMIN_PHONE = '12345678';

    public const ADMIN_PASSWORD = '123456';

    public const ADMIN_CLIENT_ID = 'a10c4102-9d0e-40ff-a301-8de8881779ac';

    public const ADMIN_CLIENT_SECRET = 'SG1aNaO9BTemG8rPWHEYAxydiYQTcE1fZWBeSu5N';

    public const USER_CLIENT_ID = 'b20d5203-9d0e-40ff-a301-8de8881779bd';

    public const USER_CLIENT_SECRET = 'TH2bObP0CUfnH9sQXIFZBzyejZRUfF2gAXCfTv6O';

    public function run(): void
    {
        $this->seedAdmin();
        $this->seedOAuthClients();

        $this->command?->info('Admin login (POST /api/v1/admin/auth/login):');
        $this->command?->line('  phone: '.self::ADMIN_PHONE);
        $this->command?->line('  password: '.self::ADMIN_PASSWORD);
        $this->command?->line('  client_id: '.self::ADMIN_CLIENT_ID);
        $this->command?->line('  client_secret: '.self::ADMIN_CLIENT_SECRET);

        $this->command?->info('User register/login (POST /api/v1/register | /api/v1/login):');
        $this->command?->line('  client_id: '.self::USER_CLIENT_ID);
        $this->command?->line('  client_secret: '.self::USER_CLIENT_SECRET);
        $this->command?->line('  grant_type: password');
    }

    private function seedAdmin(): void
    {
        Admin::withTrashed()->updateOrCreate(
            ['phone' => self::ADMIN_PHONE],
            [
                'name' => 'Administrator',
                'username' => self::ADMIN_PHONE,
                'email' => 'admin@admin.com',
                'password' => bcrypt(self::ADMIN_PASSWORD),
                'account_type' => 'super_admin',
                'status' => 'active',
                'deleted_at' => null,
            ]
        );
    }

    private function seedOAuthClients(): void
    {
        Client::query()
            ->where('provider', 'admins')
            ->where('password_client', true)
            ->where('id', '!=', self::ADMIN_CLIENT_ID)
            ->update(['revoked' => true]);

        Client::updateOrCreate(
            ['id' => self::ADMIN_CLIENT_ID],
            [
                'user_id' => null,
                'name' => 'Admin Dashboard',
                'secret' => self::ADMIN_CLIENT_SECRET,
                'provider' => 'admins',
                'redirect' => config('app.url'),
                'personal_access_client' => false,
                'password_client' => true,
                'revoked' => false,
            ]
        );

        Client::updateOrCreate(
            ['id' => self::USER_CLIENT_ID],
            [
                'user_id' => null,
                'name' => 'Mobile App',
                'secret' => self::USER_CLIENT_SECRET,
                'provider' => 'users',
                'redirect' => config('app.url'),
                'personal_access_client' => false,
                'password_client' => true,
                'revoked' => false,
            ]
        );
    }
}
