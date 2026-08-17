<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Enum\DocumenStatus;
use App\Models\Admin;
use App\Models\City;

class DbSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'ROOT',
            'email' => 'admin@admin.com',
            'password' => Hash::make('Admin/1977'),
            'phone_number' => '00000000000',
            'cpf' => '00000000000',
            'document_status' => DocumenStatus::REGULAR->value,
            'document_verified_on' => now()
        ]);

        Admin::create([
            'user_id' => 1,
        ]);

        City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP'
        ]);
    }
}
