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
    //idempotente: o scripts/instalar.ps1 roda este seeder a cada instalação
    public function run(): void
    {
        $root = User::firstOrCreate(['email' => 'admin@admin.com'], [
            'name' => 'ROOT',
            'password' => Hash::make('Admin/1977'),
            'phone_number' => '00000000000',
            'cpf' => '00000000000',
            'document_status' => DocumenStatus::REGULAR->value,
            'document_verified_on' => now()
        ]);

        //pelo id de quem foi criado: o 1 fixo apontava para outra conta se o
        //banco já tivesse usuários
        Admin::firstOrCreate(['user_id' => $root->id]);

        City::firstOrCreate(['name' => 'São Paulo', 'acronym' => 'SP'], ['state' => 'São Paulo']);
    }
}
