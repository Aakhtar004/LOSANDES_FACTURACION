<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Usuario;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FacturaV03Test extends TestCase
{
    public function test_user_can_create_invoice_with_v03_costs_and_related_records(): void
    {
        $user = Usuario::factory()->create();
        $cliente = Cliente::factory()->create();

        $response = $this->actingAs($user)->post(route('facturas.store'), $this->invoicePayload($cliente));

        $factura = Factura::query()->firstOrFail();

        $response->assertRedirect(route('facturas.show', $factura));
        $this->actingAs($user)
            ->get(route('facturas.show', $factura))
            ->assertOk()
            ->assertSee('ING-V03');
        $this->assertSame($user->getKey(), $factura->id_usuario_creador);
        $this->assertSame('ADEUDADO', $factura->estado_factura);
        $this->assertSame(105.0, (float) $factura->monto_total_calculado);
        $this->assertSame(2, $factura->salidas()->count());
        $this->assertSame(1, $factura->almacenajes()->count());
        $this->assertSame(1, $factura->pagos()->count());
        $this->assertSame(35.0, (float) $factura->almacenajes()->first()->monto_base);
        $this->assertSame(10.0, (float) $factura->pagos()->first()->monto_pen);
        $this->assertSame(15.0, (float) $factura->salidas()->first()->subtotal);
        $this->assertSame(15.0, (float) $factura->salidas()->first()->costo_sal_rampa + (float) $factura->salidas()->first()->costo_sal_montacarga);
        $this->assertDatabaseHas('tb_facturas_auditoria', [
            'id_factura' => $factura->getKey(),
            'tipo' => 'Creación',
        ]);
    }

    public function test_user_can_update_invoice_and_server_recalculates_totals_and_state(): void
    {
        $user = Usuario::factory()->create();
        $cliente = Cliente::factory()->create();
        $this->actingAs($user)->post(route('facturas.store'), $this->invoicePayload($cliente));
        $factura = Factura::query()->firstOrFail();

        $payload = $this->invoicePayload($cliente);
        $payload['estado_factura'] = 'PAGADO';
        $payload['costo_ing_rampa'] = 30;
        $payload['salidas'] = [];
        $payload['pagos'][0]['monto'] = 1000;
        $payload['_version'] = $factura->updated_at->toISOString();

        $response = $this->actingAs($user)->put(route('facturas.update', $factura), $payload);

        $response->assertRedirect(route('facturas.show', $factura));
        $factura->refresh();
        $this->assertSame('PAGADO', $factura->estado_factura);
        $this->assertTrue((bool) $factura->estado_manual);
        $this->assertSame(90.0, (float) $factura->monto_total_calculado);
        $this->assertSame(0, $factura->salidas()->count());
        $this->assertSame(1, $factura->pagos()->count());
        $this->assertDatabaseHas('tb_facturas_auditoria', [
            'id_factura' => $factura->getKey(),
            'tipo' => 'Actualización',
        ]);
    }

    public function test_user_cannot_access_another_users_invoice(): void
    {
        $owner = Usuario::factory()->create();
        $otherUser = Usuario::factory()->create();
        $cliente = Cliente::factory()->create();

        $this->actingAs($owner)->post(route('facturas.store'), $this->invoicePayload($cliente));
        $factura = Factura::query()->firstOrFail();

        $this->actingAs($otherUser)
            ->get(route('facturas.show', $factura))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('facturas.update', $factura), $this->invoicePayload($cliente))
            ->assertForbidden();
    }

    public function test_only_admin_can_view_cost_audit(): void
    {
        $admin = Usuario::factory()->create();
        $regularUser = Usuario::factory()->create();
        Role::create(['name' => 'ROL_ADMIN', 'guard_name' => 'web']);

        $admin->assignRole('ROL_ADMIN');

        $this->actingAs($regularUser)
            ->get(route('auditoria.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('auditoria.index'))
            ->assertOk();
    }

    public function test_stale_invoice_version_is_rejected_without_overwriting_data(): void
    {
        $user = Usuario::factory()->create();
        $cliente = Cliente::factory()->create();
        $this->actingAs($user)->post(route('facturas.store'), $this->invoicePayload($cliente));
        $factura = Factura::query()->firstOrFail();
        $version = $factura->updated_at->toISOString();

        $factura->forceFill([
            'nota' => 'Cambio concurrente',
            'updated_at' => now()->addMinute(),
        ])->saveQuietly();

        $payload = $this->invoicePayload($cliente);
        $payload['nota'] = 'Cambio obsoleto';
        $payload['_version'] = $version;

        $this->actingAs($user)
            ->put(route('facturas.update', $factura), $payload)
            ->assertSessionHasErrors('_version');

        $this->assertSame('Cambio concurrente', $factura->fresh()->nota);
    }

    public function test_update_reconciles_children_by_id_and_persists_field_details(): void
    {
        $user = Usuario::factory()->create();
        $cliente = Cliente::factory()->create();
        $this->actingAs($user)->post(route('facturas.store'), $this->invoicePayload($cliente));
        $factura = Factura::with(['salidas', 'pagos', 'almacenajes'])->firstOrFail();
        $salida = $factura->salidas->first();
        $pago = $factura->pagos->first();
        $almacenaje = $factura->almacenajes->first();

        $payload = $this->invoicePayload($cliente);
        $payload['salidas'] = [[
            'id_salida' => $salida->id_salida,
            'nro_salida' => $salida->nro_salida,
            'costo_sal_rampa' => 99,
        ]];
        $payload['pagos'][0]['id_pago'] = $pago->id_pago;
        $payload['almacenajes'][0]['id_almacenaje'] = $almacenaje->id_almacenaje;
        $payload['_version'] = $factura->updated_at->toISOString();

        $this->actingAs($user)->put(route('facturas.update', $factura), $payload)->assertRedirect();

        $factura->refresh();
        $evento = $factura->auditorias()->latest('id')->first();
        $this->assertSame($salida->id_salida, $factura->salidas()->first()->id_salida);
        $this->assertSame($pago->id_pago, $factura->pagos()->first()->id_pago);
        $this->assertSame($almacenaje->id_almacenaje, $factura->almacenajes()->first()->id_almacenaje);
        $this->assertNotNull($evento);
        $this->assertDatabaseHas('tb_facturas_auditoria_detalle', [
            'id_auditoria' => $evento->id,
            'seccion' => 'salida',
            'campo' => 'rampa',
            'registro_clave' => 'id_salida:' . $salida->id_salida,
            'accion' => 'cambio',
            'diferencia_monto' => '89.00',
        ]);
    }

    private function invoicePayload(Cliente $cliente): array
    {
        return [
            'id_cliente' => $cliente->getKey(),
            'fecha_emision' => '2026-10-23',
            'mic_referencia' => 'MIC-V03',
            'nro_ingreso' => 'ING-V03',
            'cant_bulto' => 2,
            'costo_ing_balanza' => 20,
            'costo_ing_rampa' => 10,
            'costo_ing_montacarga' => 5,
            'estado_factura' => null,
            'almacenajes' => [[
                'fecha_inicio' => '2026-10-01',
                'fecha_fin' => '2026-10-23',
                'moneda' => 'USD',
                'tipo_cambio' => 3.5,
                'monto_original' => 10,
            ]],
            'salidas' => [
                [
                    'nro_salida' => 'SAL-1',
                    'costo_sal_rampa' => 10,
                    'costo_sal_montacarga' => 5,
                ],
                [
                    'nro_salida' => 'SAL-2',
                    'costo_sal_balanza' => 20,
                ],
            ],
            'pagos' => [[
                'monto' => 10,
                'fecha' => '2026-10-23',
                'moneda' => 'PEN',
                'tipo_cambio' => 1,
                'notas' => 'Pago parcial',
            ]],
        ];
    }
}
