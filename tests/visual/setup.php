<?php

use App\Models\Cliente;
use App\Models\Usuario;
use App\Services\FacturaService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

$database = dirname(__DIR__, 2).'/storage/framework/visual-v03.sqlite';

if (is_file($database)) {
    unlink($database);
}

touch($database);

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE='.$database);
putenv('CACHE_STORE=array');
putenv('SESSION_DRIVER=file');
putenv('QUEUE_CONNECTION=sync');

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => $database,
    'cache.default' => 'array',
    'session.driver' => 'file',
    'queue.default' => 'sync',
]);
DB::purge();

DB::unprepared(file_get_contents(dirname(__DIR__).'/Fixtures/schema.sqlite.sql'));
(require dirname(__DIR__, 2).'/database/migrations/2026_10_23_000001_add_costos_v03.php')->up();
(require dirname(__DIR__, 2).'/database/migrations/2026_10_24_000002_ampliar_auditoria_detallada.php')->up();

$admin = Usuario::create([
    'nombre' => 'Administrador visual',
    'email' => 'visual@example.test',
    'email_verified_at' => now(),
    'password' => Hash::make('Visual123!'),
]);

DB::table('roles')->insert([
    'id' => 1,
    'name' => 'ROL_ADMIN',
    'guard_name' => 'web',
    'created_at' => now(),
    'updated_at' => now(),
]);
DB::table('model_has_roles')->insert([
    'role_id' => 1,
    'model_type' => Usuario::class,
    'model_id' => $admin->id_usuario,
]);

$cliente = Cliente::create([
    'nombre_cliente' => 'IMPORTACIONES DEL SUR S.A.C.',
    'ruc_cliente' => '20123456789',
    'estado' => 1,
]);

Cliente::create([
    'nombre_cliente' => 'TRANSPORTES ANDINOS E.I.R.L.',
    'ruc_cliente' => '20987654321',
    'estado' => 1,
]);

Auth::setUser($admin);

$factura = $app->make(FacturaService::class)->guardar([
    'id_cliente' => $cliente->id_cliente,
    'fecha_emision' => now()->toDateString(),
    'nro_ingreso' => '0501/26',
    'mic_referencia' => 'MIC-2026-0184',
    'cant_bulto' => 42,
    'nota' => 'Mercancía revisada y registrada para la validación visual V03.',
    'estado_factura' => null,
    'costo_ing_balanza' => 35,
    'costo_ing_zofra' => 22.50,
    'costo_ing_formato' => 10,
    'costo_ing_descarga' => 180,
    'costo_ing_hora_extra' => 25,
    'costo_ing_tramite' => 50,
    'costo_ing_tarja' => 18,
    'costo_ing_rampa' => 30,
    'costo_ing_montacarga' => 65,
    'almacenaje_modo_compartido' => false,
    'salidas' => [[
        'nro_salida' => '2688/26',
        'costo_sal_balanza' => 30,
        'costo_sal_zofra' => 20,
        'costo_sal_formato' => 10,
        'costo_sal_carga' => 145,
        'costo_sal_hora_extra' => 20,
        'costo_sal_tramite' => 40,
        'costo_sal_rampa' => 25,
        'costo_sal_montacarga' => 55,
    ]],
    'pagos' => [[
        'monto' => 250,
        'fecha' => now()->toDateString(),
        'moneda' => 'PEN',
        'tipo_cambio' => 1,
        'notas' => 'Transferencia bancaria',
    ]],
    'almacenajes' => [[
        'fecha_inicio' => now()->subDays(29)->toDateString(),
        'fecha_fin' => now()->toDateString(),
        'moneda' => 'PEN',
        'tipo_cambio' => 1,
        'monto_original' => 120,
    ]],
]);

echo json_encode([
    'database' => $database,
    'email' => 'visual@example.test',
    'password' => 'Visual123!',
    'factura' => $factura->id_factura,
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT).PHP_EOL;
