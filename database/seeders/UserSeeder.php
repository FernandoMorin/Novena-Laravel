<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Administrador',
            'email' => 'admin@novena.com',
            'password' => 'admin123',
        ]);

        User::factory()->ventas()->create([
            'name' => 'Empleado de Ventas',
            'email' => 'ventas@novena.com',
            'password' => 'ventas123',
        ]);

        User::factory()->almacen()->create([
            'name' => 'Empleado de Almacén',
            'email' => 'almacen@novena.com',
            'password' => 'almacen123',
        ]);

        User::factory()->create([
            'name' => 'Usuario Demo',
            'email' => 'user@novena.com',
            'password' => 'user123',
        ]);
    }
}
