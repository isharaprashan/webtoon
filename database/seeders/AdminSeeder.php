<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Default admin account: username `admin`, password `admin123` (hashed). Change it after first login. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['username' => 'admin']);

        if (! $admin->exists) {
            $admin->fill(['name' => 'Site Admin', 'email' => 'admin@toonlanka.local', 'password' => 'admin123']);
        }

        $admin->forceFill(['is_admin' => true, 'status' => 'active'])->save();
    }
}
