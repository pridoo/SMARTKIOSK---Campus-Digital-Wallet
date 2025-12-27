<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        // Admin
        User::create([
            'name' => 'System Administrator',
            'username' => 'admin',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'qr_id' => 'ADMIN-MASTER',
            'balance' => 0
        ]);

        // Student
        User::create([
            'name' => 'Juan Dela Cruz',
            'username' => 'juan',
            'password' => Hash::make('password'),
            'role' => 'student',
            'qr_id' => 'QR-5502-01',
            'balance' => 1000.00
        ]);
    }
}