<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Factura;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        
        $stats = [
            'facturas_dia' => Factura::where('id_usuario_creador', $userId)
                ->where(function ($q) {
                    $q->whereDate('created_at', now())
                      ->orWhereDate('updated_at', now());
                })->count(),
            'pendientes_sunat' => Factura::where('id_usuario_creador', $userId)
                ->where('estado_sunat', 'Pendiente')
                ->where('estado_sistema', 1)->count(),
            'clientes_activos' => Cliente::where('estado', 1)->count(),
            'ultimas_facturas' => Factura::where('id_usuario_creador', $userId)
                ->latest()->take(5)->with('cliente')->get(),
        ];

        return view('dashboard', compact('stats'));
    }
}
