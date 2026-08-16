<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Enum\DocumenStatus;
use App\Models\Admin;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::create([
            'name' => 'ROOT',
            'email' => 'admin@admin.com',
            'password' => Hash::make('Admin/1977'),
            'phone_number' => '00000000000',
            'cpf' => '00000000000',
            'document_status' => DocumenStatus::REGULAR->value,
            'document_verified_on' => now()
        ]);

        Admin::create([
            'user_id' => $user->id,
        ]);
    }
}
