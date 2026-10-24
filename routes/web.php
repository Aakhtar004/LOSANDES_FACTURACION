<?php

use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RucController;
use App\Http\Controllers\SunatController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('auditoria', [\App\Http\Controllers\AuditoriaController::class, 'index'])->middleware('role:ROL_ADMIN')->name('auditoria.index');
    Route::patch('clientes/{cliente}/reactivar', [ClienteController::class, 'reactivar'])->name('clientes.reactivar');

    // Clientes
    Route::resource('clientes', ClienteController::class);

    // Facturas - rutas específicas ANTES del resource para evitar captura por el wildcard {factura}
    Route::post('facturas/pdf-multiple', [FacturaController::class, 'generateMultiplePdf'])->name('facturas.pdf-multiple');
    Route::post('facturas/bulk-estado', [FacturaController::class, 'bulkUpdateEstado'])->name('facturas.bulk-estado');
    Route::resource('facturas', FacturaController::class);
    Route::get('facturas/{factura}/pdf', [FacturaController::class, 'streamPdf'])->name('facturas.pdf');

    // SUNAT (Acciones manuales)
    Route::post('sunat/enviar/{id}', [SunatController::class, 'enviar'])->name('sunat.enviar');

    // Consulta RUC — proxy interno a Graph Perú (50 req/min por IP)
    Route::get('/api/ruc/{ruc}', [RucController::class, 'consultar'])
        ->middleware('throttle:50,1')
        ->name('api.ruc');

    // Logs (Solo Admin)
    Route::get('logs', [LogController::class, 'index'])
        ->middleware('role:ROL_ADMIN')
        ->name('logs.index');

    // CSRF keep-alive — mantiene la sesión y devuelve un token fresco
    Route::get('/csrf-refresh', function () {
        return response()->json(['token' => csrf_token()]);
    })->name('csrf.refresh');
});

require __DIR__.'/auth.php';
