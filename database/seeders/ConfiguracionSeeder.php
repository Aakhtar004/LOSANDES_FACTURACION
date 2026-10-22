<?php

namespace Database\Seeders;

use App\Models\Configuracion;
use Illuminate\Database\Seeder;

class ConfiguracionSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'graphperu_activo' => '1',
        ];

        foreach ($defaults as $llave => $valor) {
            if (!Configuracion::where('llave', $llave)->exists()) {
                Configuracion::create([
                    'llave'      => $llave,
                    'valor'      => $valor,
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
