<?php

namespace Tests\Feature;

use App\Enums\EstadoFactura;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Usuario;
use Tests\TestCase;

class FacturaFiltrosTest extends TestCase
{
    private Usuario $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = Usuario::factory()->create();
    }

    public function test_todos_filter_matches_multiple_fields_and_escapes_like_wildcards(): void
    {
        $cliente = Cliente::factory()->create(['nombre_cliente' => 'Importadora 100% Real', 'ruc_cliente' => '20123456789']);
        $otra = Cliente::factory()->create(['nombre_cliente' => 'Logistica Sur', 'ruc_cliente' => '20999999999']);

        $match = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $cliente->id_cliente,
            'nro_ingreso' => 'ING-100%_A',
            'mic_referencia' => 'MIC-ALPHA',
            'fecha_emision' => '2026-10-10',
        ]);

        $other = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $otra->id_cliente,
            'nro_ingreso' => 'ING-1000XA',
            'mic_referencia' => 'MIC-BETA',
            'fecha_emision' => '2026-10-11',
        ]);

        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'todos', 'search_term' => '100%_A']))
            ->assertOk()
            ->assertSee($match->nro_ingreso)
            ->assertDontSee($other->nro_ingreso);

        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'todos', 'search_term' => '20123456789']))
            ->assertOk()
            ->assertSee($match->nro_ingreso)
            ->assertDontSee($other->nro_ingreso);

        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'todos', 'search_term' => (string) $other->id_factura]))
            ->assertOk()
            ->assertSee($other->nro_ingreso);
    }

    public function test_cliente_filter_supports_id_text_fallback_and_validation(): void
    {
        $clienteA = Cliente::factory()->create(['nombre_cliente' => 'Andina Cargo SAC', 'ruc_cliente' => '20111111111']);
        $clienteB = Cliente::factory()->create(['nombre_cliente' => 'Pacifica Trade EIRL', 'ruc_cliente' => '20222222222']);

        $facturaA = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $clienteA->id_cliente,
            'nro_ingreso' => 'ING-CLI-A',
            'fecha_emision' => '2026-10-10',
        ]);

        $facturaB = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $clienteB->id_cliente,
            'nro_ingreso' => 'ING-CLI-B',
            'fecha_emision' => '2026-10-10',
        ]);

        // Filtro por ID seleccionado en el combobox
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'cliente', 'search_term' => $clienteA->id_cliente]))
            ->assertOk()
            ->assertSee($facturaA->nro_ingreso)
            ->assertDontSee($facturaB->nro_ingreso);

        // Fallback si el usuario escribe texto sin elegir del desplegable
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'cliente', 'cliente_query' => 'Pacifica']))
            ->assertOk()
            ->assertSee($facturaB->nro_ingreso)
            ->assertDontSee($facturaA->nro_ingreso);

        // Validación cuando search_term no es ID válido para cliente
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'cliente', 'search_term' => 'texto-invalido']))
            ->assertRedirect(route('facturas.index'))
            ->assertSessionHasErrors('search_term');
    }

    public function test_fecha_emision_and_created_at_filters_support_range_exact_and_validation(): void
    {
        $cliente = Cliente::factory()->create();

        $f1 = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $cliente->id_cliente,
            'nro_ingreso' => 'ING-OCT-01',
            'fecha_emision' => '2026-10-01',
        ]);
        $f1->forceFill(['created_at' => '2026-10-01 10:00:00', 'updated_at' => '2026-10-01 10:00:00'])->saveQuietly();

        $f2 = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $cliente->id_cliente,
            'nro_ingreso' => 'ING-OCT-15',
            'fecha_emision' => '2026-10-15',
        ]);
        $f2->forceFill(['created_at' => '2026-10-15 14:30:00', 'updated_at' => '2026-10-15 14:30:00'])->saveQuietly();

        $f3 = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $cliente->id_cliente,
            'nro_ingreso' => 'ING-OCT-28',
            'fecha_emision' => '2026-10-28',
        ]);
        $f3->forceFill(['created_at' => '2026-10-28 09:00:00', 'updated_at' => '2026-10-28 09:00:00'])->saveQuietly();

        // Rango fecha_emision
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'fecha_emision', 'fecha_desde' => '2026-10-10', 'fecha_hasta' => '2026-10-20']))
            ->assertOk()
            ->assertSee('ING-OCT-15')
            ->assertDontSee('ING-OCT-01')
            ->assertDontSee('ING-OCT-28');

        // Compatibilidad con fecha exacta vía search_term
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'fecha_emision', 'search_term' => '2026-10-01']))
            ->assertOk()
            ->assertSee('ING-OCT-01')
            ->assertDontSee('ING-OCT-15');

        // Rango created_at
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'created_at', 'fecha_desde' => '2026-10-20', 'fecha_hasta' => '2026-10-30']))
            ->assertOk()
            ->assertSee('ING-OCT-28')
            ->assertDontSee('ING-OCT-15');

        // Error cuando fecha_hasta < fecha_desde
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'fecha_emision', 'fecha_desde' => '2026-10-20', 'fecha_hasta' => '2026-10-05']))
            ->assertRedirect(route('facturas.index'))
            ->assertSessionHasErrors('fecha_hasta');

        // Error formato de fecha inválido
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'created_at', 'fecha_desde' => '15/10/2026']))
            ->assertRedirect(route('facturas.index'))
            ->assertSessionHasErrors('fecha_desde');
    }

    public function test_estado_nro_ingreso_mic_and_updated_at_filters_and_pagination(): void
    {
        $cliente = Cliente::factory()->create();

        $pagado = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $cliente->id_cliente,
            'nro_ingreso' => 'ING-9901-Z',
            'mic_referencia' => 'MIC-8801-X',
            'estado_factura' => EstadoFactura::PAGADO->value,
            'fecha_emision' => '2026-10-12',
        ]);

        $adeudado = Factura::factory()->create([
            'id_usuario_creador' => $this->user->id_usuario,
            'id_cliente' => $cliente->id_cliente,
            'nro_ingreso' => 'ING-7702-W',
            'mic_referencia' => 'MIC-6602-Y',
            'estado_factura' => EstadoFactura::ADEUDADO->value,
            'fecha_emision' => '2026-10-13',
        ]);

        // Estado válido
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'estado_factura', 'search_term' => EstadoFactura::ADEUDADO->value]))
            ->assertOk()
            ->assertSee('ING-7702-W')
            ->assertDontSee('ING-9901-Z');

        // Estado inválido
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'estado_factura', 'search_term' => 'INEXISTENTE']))
            ->assertRedirect(route('facturas.index'))
            ->assertSessionHasErrors('search_term');

        // Búsqueda parcial nro_ingreso
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'nro_ingreso', 'search_term' => '9901']))
            ->assertOk()
            ->assertSee('ING-9901-Z')
            ->assertDontSee('ING-7702-W');

        // Búsqueda parcial mic_referencia
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'mic_referencia', 'search_term' => '6602']))
            ->assertOk()
            ->assertSee('ING-7702-W')
            ->assertDontSee('ING-9901-Z');

        // updated_at solo ordena (ignora search_term)
        $this->actingAs($this->user)
            ->get(route('facturas.index', ['sort_by' => 'updated_at', 'sort_order' => 'asc']))
            ->assertOk()
            ->assertSee('ING-9901-Z')
            ->assertSee('ING-7702-W');
    }

    public function test_pagination_preserves_filter_query_params(): void
    {
        $cliente = Cliente::factory()->create();

        for ($i = 1; $i <= 12; $i++) {
            Factura::factory()->create([
                'id_usuario_creador' => $this->user->id_usuario,
                'id_cliente' => $cliente->id_cliente,
                'nro_ingreso' => sprintf('ING-PAGE-%02d', $i),
                'estado_factura' => EstadoFactura::PENDIENTE->value,
                'fecha_emision' => '2026-10-14',
            ]);
        }

        $response = $this->actingAs($this->user)
            ->get(route('facturas.index', [
                'sort_by' => 'estado_factura',
                'search_term' => EstadoFactura::PENDIENTE->value,
                'sort_order' => 'desc',
            ]));

        $response->assertOk();
        $response->assertSee('sort_by=estado_factura');
        $response->assertSee('search_term=PENDIENTE');
        $response->assertSee('page=2');
    }
}
