<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'fafa',
            'email' => 'loovvaa@gmail.com',
            'password' => '123',
        ]);

        User::create([
            'name' => 'fangelzz',
            'email' => 'njel@gmail.com',
            'password' => '123',
        ]);
    }
}
