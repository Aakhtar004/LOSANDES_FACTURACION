<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Crear Roles si no existen (aunque el SQL script ya los inserta, esto asegura en entorno de dev)
        // Como usamos script SQL manual, idealmente esto ya está.
        // Pero usamos firstOrCreate para evitar duplicados si corremos el seeder.
        $roleAdmin = Role::firstOrCreate(['name' => 'ROL_ADMIN']);
        $roleFacturacion = Role::firstOrCreate(['name' => 'ROL_FACTURACION']);

        // Usuario Admin
        $admin = Usuario::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'nombre' => 'Administrador',
                'password' => Hash::make('password'),
            ]
        );

        $admin->assignRole($roleAdmin);

        // SEED DE PRUEBA (Solo si estamos en local o demo)
        if (app()->environment('local')) {
            // Crear 5 clientes
            $clientes = \App\Models\Cliente::factory(5)->create();

            // Crear 10 facturas asociadas a esos clientes
            \App\Models\Factura::factory(10)->recycle($clientes)->create();
        }
    }
}
