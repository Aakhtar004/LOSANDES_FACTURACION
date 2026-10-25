<?php

use App\Models\Cliente;
use App\Models\FacturaAuditoria;
use App\Models\Usuario;
use App\Services\FacturaService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
putenv('CACHE_STORE=array');
putenv('SESSION_DRIVER=array');
putenv('QUEUE_CONNECTION=sync');

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::unprepared(file_get_contents(__DIR__.'/Fixtures/schema.sqlite.sql'));
(require dirname(__DIR__).'/database/migrations/2026_10_23_000001_add_costos_v03.php')->up();
(require dirname(__DIR__).'/database/migrations/2026_10_24_000002_ampliar_auditoria_detallada.php')->up();

$user = Usuario::create([
    'nombre' => 'Prueba V03',
    'email' => 'v03@example.test',
    'password' => 'password',
]);
Auth::setUser($user);

$cliente = Cliente::create([
    'nombre_cliente' => 'Cliente de prueba',
    'ruc_cliente' => '20123456789',
    'estado' => 1,
]);

$factura = $app->make(FacturaService::class)->guardar([
    'id_cliente' => $cliente->id_cliente,
    'fecha_emision' => '2026-10-23',
    'cant_bulto' => 1,
    'costo_ing_rampa' => 10,
    'costo_ing_montacarga' => 5,
    'estado_factura' => null,
    'salidas' => [[
        'nro_salida' => 'S-1',
        'costo_sal_rampa' => 2,
        'costo_sal_montacarga' => 3,
    ]],
    'pagos' => [[
        'monto' => 20,
        'fecha' => '2026-10-23',
        'moneda' => 'PEN',
        'tipo_cambio' => 1,
        'notas' => 'Prueba',
    ]],
    'almacenajes' => [[
        'fecha_inicio' => '2026-10-01',
        'fecha_fin' => '2026-10-23',
        'moneda' => 'USD',
        'tipo_cambio' => 3.5,
        'monto_original' => 10,
    ]],
]);

$checks = [
    'total' => (float) $factura->monto_total_calculado === 55.0,
    'estado' => $factura->estado_factura === 'ADEUDADO',
    'salida' => (float) $factura->salidas->first()->subtotal === 5.0,
    'almacenaje' => (float) $factura->almacenajes->first()->monto_base === 35.0,
    'auditoria' => FacturaAuditoria::where('id_factura', $factura->id_factura)->exists(),
    'ruta_admin' => in_array(
        'role:ROL_ADMIN',
        $app['router']->getRoutes()->getByName('auditoria.index')->gatherMiddleware(),
        true,
    ),
    'pdf_usd_separado' => str_contains(
        view('facturas.pdf', ['factura' => $factura])->render(),
        'ALMACENAJE USD 10.00',
    ),
];

foreach ($checks as $name => $passed) {
    if (! $passed) {
        fwrite(STDERR, "Falló la comprobación: {$name}\n");
        exit(1);
    }
}

echo "Smoke V03 OK\n";
