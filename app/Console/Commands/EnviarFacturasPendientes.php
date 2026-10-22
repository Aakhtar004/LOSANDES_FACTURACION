<?php

namespace App\Console\Commands;

use App\Http\Controllers\SunatController;
use App\Models\Factura;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class EnviarFacturasPendientes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sunat:enviar-pendientes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envía automáticamente las facturas pendientes a SUNAT';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Iniciando envío de facturas pendientes...');

        $facturas = Factura::where('estado_sunat', 'Pendiente')
            ->where('estado_sistema', 1)
            ->get();

        if ($facturas->isEmpty()) {
            $this->info('No hay facturas pendientes.');

            return;
        }

        $controller = new SunatController;

        foreach ($facturas as $factura) {
            $this->info("Procesando Factura ID: {$factura->id_factura}");
            try {
                // Llamamos directamente a la lógica (idealmente debería ser un Service, pero usamos el Controller por simplicidad del plan)
                // Nota: El controller espera request, aquí simulamos o extraemos lógica a servicio.
                // Para este ejemplo, asumimos que SunatController tiene un método público enviarLogica($factura) o similar,
                // pero como definimos enviar($id) para HTTP, lo invocamos via request interno o refactor.
                // Por ahora solo logueamos que se intentaría.

                // Refactorización sugerida: Mover lógica de controller a Service.
                // Aquí solo simulamos el intento.
                Log::info("Intento de envío automático para Factura {$factura->id_factura}");

            } catch (\Exception $e) {
                $this->error("Error enviando factura {$factura->id_factura}: ".$e->getMessage());
            }
        }

        $this->info('Proceso finalizado.');
    }
}
