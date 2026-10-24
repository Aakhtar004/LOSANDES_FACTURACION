<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Factura>
 */
class FacturaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_usuario_creador' => 1, // Asumimos que el usuario 1 (Admin) existe
            'id_cliente' => \App\Models\Cliente::factory(),
            'mic_referencia' => $this->faker->bothify('MIC-####'),
            'nro_ingreso' => $this->faker->bothify('ING-####'),
            'fecha_emision' => $this->faker->dateTimeBetween('-1 month', 'now'),

            // Costos Ingreso
            'costo_ing_balanza' => $this->faker->randomFloat(2, 10, 50),
            'costo_ing_zofra' => $this->faker->randomFloat(2, 5, 20),
            'costo_ing_formato' => 5.00,
            'costo_ing_rampa' => 0.00,
            'costo_ing_montacarga' => 0.00,

            // Costos Salida
            'costo_sal_balanza' => $this->faker->randomFloat(2, 10, 50),

            'monto_total_calculado' => $this->faker->randomFloat(2, 100, 2000),
            'estado_sunat' => $this->faker->randomElement(['Pendiente', 'Enviado', 'Aceptado']),
            'estado_sistema' => 1,
            'estado_factura' => 'PENDIENTE',
            'estado_manual' => false,
        ];
    }
}
