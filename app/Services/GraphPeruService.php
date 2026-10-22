<?php

namespace App\Services;

use App\Models\Configuracion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GraphPeruService
{
    private const API_BASE = 'https://graphperu.daustinn.com/api/query/';
    private const TIMEOUT  = 6; // segundos

    /**
     * Consulta un RUC en la API de Graph Perú.
     *
     * @return array{nombre?: string, estado?: string, condicion?: string, direccion?: string, distrito?: string, provincia?: string, region?: string, error?: string}
     */
    public function consultarRuc(string $ruc): array
    {
        // 1. Validar formato
        if (!$this->validarRuc($ruc)) {
            return ['error' => 'RUC inválido. Debe tener exactamente 11 dígitos numéricos.'];
        }

        // 2. Verificar feature toggle
        if (Configuracion::get('graphperu_activo') !== '1') {
            return ['error' => 'La consulta de RUC está deshabilitada en este momento.'];
        }

        $inicio = microtime(true);

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->withHeaders(['Accept' => 'application/json'])
                ->get(self::API_BASE . $ruc);

            $ms = round((microtime(true) - $inicio) * 1000);

            if ($response->failed()) {
                Log::warning('GraphPeru: respuesta fallida', [
                    'ruc'    => $ruc,
                    'status' => $response->status(),
                    'ms'     => $ms,
                ]);
                return ['error' => 'El servicio de consulta RUC no está disponible. Intente más tarde.'];
            }

            $data = $response->json();

            if (empty($data) || !isset($data['name'])) {
                Log::warning('GraphPeru: respuesta inesperada o RUC no encontrado', [
                    'ruc'  => $ruc,
                    'body' => $data,
                    'ms'   => $ms,
                ]);
                return ['error' => 'RUC no encontrado en el padrón de SUNAT.'];
            }

            Log::info('GraphPeru: consulta exitosa', [
                'ruc'    => $ruc,
                'nombre' => $data['name'],
                'estado' => $data['state'] ?? null,
                'ms'     => $ms,
            ]);

            return [
                'nombre'    => $data['name']     ?? null,
                'estado'    => $data['state']    ?? null,
                'condicion' => $data['condition'] ?? null,
                'direccion' => $data['address']   ?? null,
                'distrito'  => $data['district']  ?? null,
                'provincia' => $data['province']  ?? null,
                'region'    => $data['region']    ?? null,
            ];

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $ms = round((microtime(true) - $inicio) * 1000);
            Log::error('GraphPeru: connection error', [
                'ruc'   => $ruc,
                'error' => $e->getMessage(),
                'ms'    => $ms,
            ]);
            return ['error' => 'No se pudo conectar al servicio de consulta RUC. Ingresa los datos manualmente.'];
        } catch (\Throwable $e) {
            Log::error('GraphPeru: unexpected error', [
                'ruc'   => $ruc,
                'error' => $e->getMessage(),
            ]);
            return ['error' => 'Error inesperado al consultar el RUC. Ingresa los datos manualmente.'];
        }
    }

    /**
     * Valida que sea exactamente 11 dígitos numéricos.
     */
    private function validarRuc(string $ruc): bool
    {
        return (bool) preg_match('/^\d{11}$/', $ruc);
    }
}
