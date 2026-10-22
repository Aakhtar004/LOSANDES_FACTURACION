<?php

namespace App\Http\Controllers;

use App\Services\GraphPeruService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RucController extends Controller
{
    public function __construct(private readonly GraphPeruService $service) {}

    /**
     * Consulta un RUC vía Graph Perú.
     * Solo accesible para usuarios autenticados.
     * Limitado por throttle:50,1 en la ruta.
     */
    public function consultar(string $ruc): JsonResponse
    {
        // Validación básica antes de llegar al servicio
        if (!preg_match('/^\d{11}$/', $ruc)) {
            return response()->json([
                'success' => false,
                'error'   => 'El RUC debe tener exactamente 11 dígitos numéricos.',
            ], 422);
        }

        $resultado = $this->service->consultarRuc($ruc);

        if (isset($resultado['error'])) {
            return response()->json([
                'success' => false,
                'error'   => $resultado['error'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data'    => $resultado,
        ]);
    }
}
