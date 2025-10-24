<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Developer',
                'email' => 'developer@arkadayalogistics.com',
                'password' => Hash::make('password'),
                'role' => 'developer',
            ],
            [
                'name' => 'Juslish',
                'email' => 'juslish@arkadayalogistics.com',
                'password' => Hash::make('password'),
                'role' => 'manager_operation',
            ],
            [
                'name' => 'Kharisma',
                'email' => 'kharisma@arkadayalogistics.com',
                'password' => Hash::make('password'),
                'role' => 'sales',
            ],
            [
                'name' => 'Citra',
                'email' => 'citra@arkadayalogistics.com',
                'password' => Hash::make('password'),
                'role' => 'operator',
            ],
            [
                'name' => 'Nia',
                'email' => 'nia@arkadayalogistics.com',
                'password' => Hash::make('password'),
                'role' => 'finance',
            ],
            [
                'name' => 'Ulil',
                'email' => 'ulil@arkadayalogistics.com',
                'password' => Hash::make('password'),
                'role' => 'finance',
            ],
            // [
            //     'name' => 'John Doe',
            //     'email' => 'john.doe@example.com',
            //     'password' => Hash::make('password'),
            // ],
            // [
            //     'name' => 'Jane Smith',
            //     'email' => 'jane.smith@example.com',
            //     'password' => Hash::make('password'),
            // ],
            // [
            //     'name' => 'Bob Johnson',
            //     'email' => 'bob.johnson@example.com',
            //     'password' => Hash::make('password'),
            // ],
            // [
            //     'name' => 'Alice Brown',
            //     'email' => 'alice.brown@example.com',
            //     'password' => Hash::make('password'),
            // ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
