<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('admin_users')->insert([
            'username' => 'admin',
            'email' => 'admin@smkmultistudi.sch.id',
            'password' => Hash::make('admin123'),
            'name' => 'Administrator',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

