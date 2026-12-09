<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
          // Admin
        // User::create([
        //     'name' => 'Admin',
        //     'email' => 'admin@gmail.com',
        //     'password' => Hash::make('admin123'),
        //     'role' => 'admin'
        // ]);

        // Employee
        // User::create([
        //     'name' => 'Employee',
        //     'email' => 'employee@gmail.com',
        //     'password' => Hash::make('emp123'),
        //     'role' => 'employee'
        // ]);

User::factory(10)->create();
    }
}
