<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdminSeeder extends Seeder
{
    /**
     * Seed initial admin account idempotently.
     */
    public function run(): void
    {
        $admins = [
            [
                'username' => 'admin',
                'password_hash' => '$2y$12$YxFDbb4Yl3tvt8ZuFRf1Ce7e1KIpBNCe4tpPUTA5Kvs9uEnEwlz6y',
                'nama' => 'Administrator AcPair',
            ],
        ];

        foreach ($admins as $admin) {
            $exists = DB::table('admin')
                ->where('username', $admin['username'])
                ->exists();

            if (! $exists) {
                DB::table('admin')->insert($admin);
            }
        }
    }
}