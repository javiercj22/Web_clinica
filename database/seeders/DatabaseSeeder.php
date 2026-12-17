<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD');
        if (blank($password)) {
            throw new RuntimeException('Defina ADMIN_PASSWORD en el archivo .env antes de ejecutar los seeders.');
        }

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@centromedicopg.test')],
            ['name' => env('ADMIN_NAME', 'Administrador'), 'password' => Hash::make($password), 'role' => 'superadmin', 'is_active' => true]
        );

        $this->call(DemoContentSeeder::class);
    }
}
