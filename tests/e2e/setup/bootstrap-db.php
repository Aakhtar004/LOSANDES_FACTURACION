<?php

declare(strict_types=1);

/**
 * Isolated MariaDB/MySQL bootstrap script for Playwright E2E tests.
 * SAFETY GUARD: Refuses to run unless APP_ENV=testing and DB_DATABASE starts with "losandes_e2e_".
 */

$root = dirname(__DIR__, 3);
$dbHost = getenv('E2E_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('E2E_DB_PORT') ?: '3306';
$dbName = getenv('E2E_DB_DATABASE') ?: 'losandes_e2e_test';
$dbUser = getenv('E2E_DB_USERNAME') ?: 'root';
$dbPass = getenv('E2E_DB_PASSWORD');
if ($dbPass === false) {
    $dbPass = '';
    $envPath = $root.'/.env';
    if (is_file($envPath)) {
        foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (str_starts_with(trim($line), '#')) {
                continue;
            }
            if (preg_match('/^DB_PASSWORD=(.*)$/', $line, $m)) {
                $dbPass = trim($m[1], " \t\"'");
            }
        }
    }
}

$appEnv = getenv('APP_ENV') ?: 'testing';

if ($appEnv === 'production') {
    fwrite(STDERR, "ABORT: Refusing to bootstrap database in APP_ENV=production.\n");
    exit(1);
}

if (!preg_match('/^losandes_e2e_[a-z0-9_]+$/i', $dbName)) {
    fwrite(STDERR, "ABORT: Unsafe DB_DATABASE '{$dbName}'. Must match /^losandes_e2e_[a-z0-9_]+$/.\n");
    exit(1);
}

if (in_array(strtolower($dbName), ['db_facturacion', 'db_facturacion2', 'sistema_facturacion', 'mysql', 'information_schema', 'performance_schema'], true)) {
    fwrite(STDERR, "ABORT: Protected database '{$dbName}' is forbidden.\n");
    exit(1);
}

// 1. Recreate isolated database cleanly
$pdo = new PDO("mysql:host={$dbHost};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec("DROP DATABASE IF EXISTS `{$dbName}`");
$pdo->exec("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$dbName}`");

// 2. Import schema.sql cleanly
$schema = file_get_contents($root.'/database/schema.sql');
if ($schema === false) {
    fwrite(STDERR, "ABORT: Could not read database/schema.sql\n");
    exit(1);
}
$pdo->exec($schema);

// 3. Ensure Laravel environment points strictly to isolated database (never touches .env or bootstrap/cache/config.php)
putenv('APP_ENV=testing');
putenv('APP_DEBUG=true');
putenv('APP_URL=http://127.0.0.1:8015');
putenv('APP_CONFIG_CACHE='.$root.'/storage/framework/e2e-no-config.php');
putenv('APP_ROUTES_CACHE='.$root.'/storage/framework/e2e-no-routes.php');
putenv('DB_CONNECTION=mysql');
putenv("DB_HOST={$dbHost}");
putenv("DB_PORT={$dbPort}");
putenv("DB_DATABASE={$dbName}");
putenv("DB_USERNAME={$dbUser}");
putenv("DB_PASSWORD={$dbPass}");
putenv('CACHE_STORE=array');
putenv('SESSION_DRIVER=file');
putenv('QUEUE_CONNECTION=sync');
putenv('MAIL_MAILER=log');

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

config([
    'app.env' => 'testing',
    'app.url' => 'http://127.0.0.1:8015',
    'database.default' => 'mysql',
    'database.connections.mysql.host' => $dbHost,
    'database.connections.mysql.port' => $dbPort,
    'database.connections.mysql.database' => $dbName,
    'database.connections.mysql.username' => $dbUser,
    'database.connections.mysql.password' => $dbPass,
    'cache.default' => 'array',
    'session.driver' => 'file',
    'queue.default' => 'sync',
    'mail.default' => 'log',
]);

Illuminate\Support\Facades\DB::purge();

// Extra safety verification after Laravel bootstrap
$activeDb = Illuminate\Support\Facades\DB::connection()->getDatabaseName();
if ($activeDb !== $dbName) {
    fwrite(STDERR, "ABORT: Connected database '{$activeDb}' does not match expected '{$dbName}'.\n");
    exit(1);
}

// 4. Apply detailed audit migration if missing
if (!Illuminate\Support\Facades\Schema::hasTable('tb_facturas_auditoria_detalle')) {
    (require $root.'/database/migrations/2026_10_24_000002_ampliar_auditoria_detallada.php')->up();
}

use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Factura;
use App\Models\Usuario;
use App\Services\FacturaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// 5. Seed minimal configuration & role
Configuracion::updateOrCreate(['llave' => 'graphperu_activo'], ['valor' => '1', 'updated_at' => now()]);

$roleId = DB::table('roles')->insertGetId([
    'name' => 'ROL_ADMIN',
    'guard_name' => 'web',
    'created_at' => now(),
    'updated_at' => now(),
]);

$password = 'E2ePassword123!';
$hash = Hash::make($password);

$admin = Usuario::create([
    'nombre' => 'Admin E2E',
    'email' => 'admin@e2e.test',
    'email_verified_at' => now(),
    'password' => $hash,
]);

DB::table('model_has_roles')->insert([
    'role_id' => $roleId,
    'model_type' => Usuario::class,
    'model_id' => $admin->id_usuario,
]);

$operador1 = Usuario::create([
    'nombre' => 'Operador Uno E2E',
    'email' => 'operador1@e2e.test',
    'email_verified_at' => now(),
    'password' => $hash,
]);

$operador2 = Usuario::create([
    'nombre' => 'Operador Dos E2E',
    'email' => 'operador2@e2e.test',
    'email_verified_at' => now(),
    'password' => $hash,
]);

// 6. Seed synthetic clients (3 active + 1 inactive)
$clienteA = Cliente::create([
    'nombre_cliente' => 'E2E ANDINA IMPORTACIONES SAC',
    'ruc_cliente' => '20100000001',
    'estado' => 1,
]);

$clienteB = Cliente::create([
    'nombre_cliente' => 'E2E PACIFICO LOGISTICA EIRL',
    'ruc_cliente' => '20100000002',
    'estado' => 1,
]);

$clienteC = Cliente::create([
    'nombre_cliente' => 'E2E FRONTERA CARGO SRL',
    'ruc_cliente' => '20100000003',
    'estado' => 1,
]);

$clienteInactivo = Cliente::create([
    'nombre_cliente' => 'E2E CLIENTE INACTIVO SAC',
    'ruc_cliente' => '20100000004',
    'estado' => 0,
]);

$service = $app->make(FacturaService::class);

// 7. Seed baseline invoices owned by admin (various states & currencies)
Auth::setUser($admin);

$baseDate = now()->format('Y-m-d');
$lastMonth = now()->subDays(29)->format('Y-m-d');

$facPendiente = $service->guardar([
    'id_cliente' => $clienteA->id_cliente,
    'fecha_emision' => $baseDate,
    'nro_ingreso' => 'E2E-ING-001',
    'mic_referencia' => 'E2E-MIC-001',
    'cant_bulto' => 10,
    'nota' => 'Factura base PENDIENTE',
    'estado_factura' => null,
    'costo_ing_balanza' => 50,
    'costo_ing_zofra' => 20,
    'costo_ing_formato' => 10,
    'costo_ing_descarga' => 100,
    'costo_ing_hora_extra' => 0,
    'costo_ing_tramite' => 40,
    'costo_ing_tarja' => 15,
    'costo_ing_rampa' => 25,
    'costo_ing_montacarga' => 30,
    'almacenaje_modo_compartido' => false,
    'salidas' => [],
    'pagos' => [],
    'almacenajes' => [[
        'fecha_inicio' => $lastMonth,
        'fecha_fin' => $baseDate,
        'moneda' => 'PEN',
        'tipo_cambio' => 1,
        'monto_original' => 110,
    ]],
]);

$facPagado = $service->guardar([
    'id_cliente' => $clienteB->id_cliente,
    'fecha_emision' => now()->subDays(5)->format('Y-m-d'),
    'nro_ingreso' => 'E2E-ING-002',
    'mic_referencia' => 'E2E-MIC-002',
    'cant_bulto' => 5,
    'nota' => 'Factura base PAGADO sin salidas',
    'estado_factura' => null,
    'costo_ing_balanza' => 100,
    'costo_ing_zofra' => 50,
    'almacenaje_modo_compartido' => false,
    'salidas' => [],
    'pagos' => [[
        'monto' => 75,
        'fecha' => $baseDate,
        'moneda' => 'PEN',
        'tipo_cambio' => 1,
        'notas' => 'Adelanto inicial',
    ]],
    'almacenajes' => [],
]);

$facAdeudado = $service->guardar([
    'id_cliente' => $clienteA->id_cliente,
    'fecha_emision' => now()->subDays(10)->format('Y-m-d'),
    'nro_ingreso' => 'E2E-ING-003',
    'mic_referencia' => 'E2E-MIC-003',
    'cant_bulto' => 24,
    'nota' => 'Factura base ADEUDADO con almacenaje USD',
    'estado_factura' => null,
    'costo_ing_balanza' => 35,
    'costo_ing_descarga' => 120,
    'costo_ing_rampa' => 30,
    'costo_ing_montacarga' => 45,
    'almacenaje_modo_compartido' => false,
    'salidas' => [[
        'nro_salida' => 'SAL-E2E-1',
        'costo_sal_balanza' => 30,
        'costo_sal_carga' => 100,
        'costo_sal_rampa' => 20,
        'costo_sal_montacarga' => 50,
    ]],
    'pagos' => [[
        'monto' => 100,
        'fecha' => $baseDate,
        'moneda' => 'USD',
        'tipo_cambio' => 3.70,
        'notas' => 'Pago parcial USD',
    ]],
    'almacenajes' => [[
        'fecha_inicio' => $lastMonth,
        'fecha_fin' => $baseDate,
        'moneda' => 'USD',
        'tipo_cambio' => 3.70,
        'monto_original' => 100,
    ]],
]);

$facCancelado = $service->guardar([
    'id_cliente' => $clienteC->id_cliente,
    'fecha_emision' => now()->subDays(15)->format('Y-m-d'),
    'nro_ingreso' => 'E2E-ING-004',
    'mic_referencia' => 'E2E-MIC-004',
    'cant_bulto' => 8,
    'nota' => 'Factura base CANCELADO',
    'estado_factura' => null,
    'costo_ing_balanza' => 50,
    'almacenaje_modo_compartido' => false,
    'salidas' => [[
        'nro_salida' => 'SAL-E2E-2',
        'costo_sal_balanza' => 50,
    ]],
    'pagos' => [[
        'monto' => 100,
        'fecha' => $baseDate,
        'moneda' => 'PEN',
        'tipo_cambio' => 1,
        'notas' => 'Pago total',
    ]],
    'almacenajes' => [],
]);

// Extra invoice with legacy salida columns (no tb_facturas_salida rows)
$facLegacy = new Factura([
    'id_usuario_creador' => $admin->id_usuario,
    'id_cliente' => $clienteB->id_cliente,
    'fecha_emision' => now()->subDays(20)->format('Y-m-d'),
    'nro_ingreso' => 'E2E-LEGACY-005',
    'mic_referencia' => 'E2E-MIC-LEG',
    'cant_bulto' => 3,
    'nota' => 'Factura historica legacy',
    'costo_ing_balanza' => 40,
    'costo_sal_balanza' => 25,
    'costo_sal_carga' => 35,
    'estado_factura' => 'PENDIENTE',
    'estado_manual' => 0,
    'estado_sistema' => 1,
]);
$facLegacy->save();

// 8. Seed invoices for operador1 and operador2 (for ownership isolation tests)
Auth::setUser($operador1);
$facOp1 = $service->guardar([
    'id_cliente' => $clienteA->id_cliente,
    'fecha_emision' => $baseDate,
    'nro_ingreso' => 'E2E-OP1-001',
    'mic_referencia' => 'E2E-MIC-OP1',
    'cant_bulto' => 4,
    'nota' => 'Factura de operador 1',
    'estado_factura' => null,
    'costo_ing_balanza' => 80,
    'almacenaje_modo_compartido' => false,
    'salidas' => [],
    'pagos' => [],
    'almacenajes' => [],
]);

Auth::setUser($operador2);
$facOp2 = $service->guardar([
    'id_cliente' => $clienteB->id_cliente,
    'fecha_emision' => $baseDate,
    'nro_ingreso' => 'E2E-OP2-001',
    'mic_referencia' => 'E2E-MIC-OP2',
    'cant_bulto' => 7,
    'nota' => 'Factura privada de operador 2',
    'estado_factura' => null,
    'costo_ing_balanza' => 120,
    'almacenaje_modo_compartido' => false,
    'salidas' => [[
        'nro_salida' => 'SAL-OP2-1',
        'costo_sal_balanza' => 50,
    ]],
    'pagos' => [],
    'almacenajes' => [],
]);

$authDir = $root.'/tests/e2e/.auth';
if (!is_dir($authDir)) {
    mkdir($authDir, 0775, true);
}

$seed = [
    'database' => $dbName,
    'baseUrl' => 'http://127.0.0.1:8015',
    'password' => $password,
    'users' => [
        'admin' => ['id' => $admin->id_usuario, 'email' => $admin->email, 'nombre' => $admin->nombre],
        'operador1' => ['id' => $operador1->id_usuario, 'email' => $operador1->email, 'nombre' => $operador1->nombre],
        'operador2' => ['id' => $operador2->id_usuario, 'email' => $operador2->email, 'nombre' => $operador2->nombre],
    ],
    'clientes' => [
        'a' => ['id' => $clienteA->id_cliente, 'nombre' => $clienteA->nombre_cliente, 'ruc' => $clienteA->ruc_cliente],
        'b' => ['id' => $clienteB->id_cliente, 'nombre' => $clienteB->nombre_cliente, 'ruc' => $clienteB->ruc_cliente],
        'c' => ['id' => $clienteC->id_cliente, 'nombre' => $clienteC->nombre_cliente, 'ruc' => $clienteC->ruc_cliente],
        'inactivo' => ['id' => $clienteInactivo->id_cliente, 'nombre' => $clienteInactivo->nombre_cliente, 'ruc' => $clienteInactivo->ruc_cliente],
    ],
    'facturas' => [
        'pendiente' => $facPendiente->id_factura,
        'pagado' => $facPagado->id_factura,
        'adeudado' => $facAdeudado->id_factura,
        'cancelado' => $facCancelado->id_factura,
        'legacy' => $facLegacy->id_factura,
        'op1' => $facOp1->id_factura,
        'op2' => $facOp2->id_factura,
        'op2SalidaId' => $facOp2->salidas()->first()?->id_salida,
    ],
];

file_put_contents($authDir.'/seed.json', json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo json_encode([
    'ok' => true,
    'database' => $dbName,
    'users' => count($seed['users']),
    'clientes' => count($seed['clientes']),
    'facturas' => 7,
], JSON_UNESCAPED_SLASHES).PHP_EOL;
