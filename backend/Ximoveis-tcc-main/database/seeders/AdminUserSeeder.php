<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Cria a conta administrativa padrão (login "admin" / senha "admin").
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrador',
                'email' => 'admin@admin.com',
                'password' => 'admin',
                'phone_number' => '00000000000',
                'cpf' => '00000000000',
            ]
        );

        Admin::updateOrCreate(
            ['user_id' => $admin->id],
            ['granted_by' => $admin->id]
        );
    }
}