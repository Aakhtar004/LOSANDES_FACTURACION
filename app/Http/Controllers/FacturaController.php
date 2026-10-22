<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFacturaRequest;
use App\Models\Cliente;
use App\Models\Factura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class FacturaController extends Controller
{
    public function index(Request $request)
    {
        $query = Factura::with('cliente', 'usuario')
            ->where('tb_facturas.id_usuario_creador', Auth::id())
            ->where('tb_facturas.estado_sistema', 1);

        // Obtener clientes activos para el selector
        $clientes = Cliente::where('estado', 1)
            ->orderBy('nombre_cliente')
            ->get(['id_cliente', 'nombre_cliente']);

        // Aplicar filtros de búsqueda según el tipo seleccionado
        if ($request->filled('search_term') && $request->get('sort_by') !== 'updated_at') {
            $searchTerm = $request->get('search_term');
            $sortBy = $request->get('sort_by', 'updated_at');

            switch ($sortBy) {
                case 'cliente':
                    // Filtrar por ID de cliente seleccionado
                    $query->where('tb_facturas.id_cliente', $searchTerm);
                    break;
                case 'nro_ingreso':
                    $query->where('tb_facturas.nro_ingreso', 'LIKE', "%{$searchTerm}%");
                    break;
                case 'mic_referencia':
                    $query->where('tb_facturas.mic_referencia', 'LIKE', "%{$searchTerm}%");
                    break;
                case 'estado_factura':
                    $query->where('tb_facturas.estado_factura', $searchTerm);
                    break;
                case 'fecha_emision':
                case 'created_at':
                    // Buscar por fecha exacta (el input type="date" ya envía formato Y-m-d)
                    if ($searchTerm) {
                        $query->whereDate($sortBy, $searchTerm);
                    }
                    break;
            }
        }

        // Aplicar ordenamiento
        $sortBy = $request->get('sort_by', 'updated_at');
        $sortOrder = $request->get('sort_order', 'desc');

        switch ($sortBy) {
            case 'cliente':
                $query->join('tb_clientes', 'tb_facturas.id_cliente', '=', 'tb_clientes.id_cliente')
                      ->orderBy('tb_clientes.nombre_cliente', $sortOrder)
                      ->select('tb_facturas.*');
                break;
            case 'nro_ingreso':
                $query->orderBy('tb_facturas.nro_ingreso', $sortOrder);
                break;
            case 'mic_referencia':
                $query->orderBy('tb_facturas.mic_referencia', $sortOrder);
                break;
            case 'estado_factura':
                $query->orderBy('tb_facturas.estado_factura', $sortOrder);
                break;
            case 'created_at':
                $query->orderBy('created_at', $sortOrder);
                break;
            case 'fecha_emision':
                $query->orderBy('fecha_emision', $sortOrder);
                break;
            case 'updated_at':
            default:
                $query->orderBy('updated_at', $sortOrder);
                break;
        }

        $facturas = $query->paginate(10);

        return view('facturas.index', compact('facturas', 'clientes'));
    }

    public function create()
    {
        $clientes = Cliente::where('estado', 1)->get();

        return view('facturas.create', compact('clientes'));
    }

    public function store(StoreFacturaRequest $request)
    {
        $factura = Factura::create($request->validated());

        // Guardar almacenajes si existen
        if ($request->has('almacenajes') && is_array($request->almacenajes)) {
            foreach ($request->almacenajes as $almacenaje) {
                if (isset($almacenaje['monto_original']) && $almacenaje['monto_original'] > 0) {
                    $moneda     = $almacenaje['moneda'] ?? 'PEN';
                    $tipoCambio = isset($almacenaje['tipo_cambio']) ? floatval($almacenaje['tipo_cambio']) : 1.0000;
                    $factura->almacenajes()->create([
                        'fecha_inicio'   => $almacenaje['fecha_inicio'],
                        'fecha_fin'      => $almacenaje['fecha_fin'],
                        'moneda'         => $moneda,
                        'tipo_cambio'    => $tipoCambio,
                        'monto_original' => floatval($almacenaje['monto_original']),
                        'monto_base'     => floatval($almacenaje['monto_base']),
                    ]);
                }
            }
        }

        // Guardar salidas múltiples si existen
        if ($request->has('salidas') && is_array($request->salidas)) {
            foreach ($request->salidas as $i => $salida) {
                $factura->salidas()->create([
                    'nro_salida'           => $salida['nro_salida']         ?? ($i + 1),
                    'costo_sal_balanza'    => $salida['costo_sal_balanza']    ?? 0,
                    'costo_sal_zofra'      => $salida['costo_sal_zofra']      ?? 0,
                    'costo_sal_formato'    => $salida['costo_sal_formato']    ?? 0,
                    'costo_sal_carga'      => $salida['costo_sal_carga']      ?? 0,
                    'costo_sal_hora_extra' => $salida['costo_sal_hora_extra'] ?? 0,
                    'costo_sal_tramite'    => $salida['costo_sal_tramite']    ?? 0,
                ]);
            }
        }

        // Guardar pagos adelantados si existen
        if ($request->has('pagos') && is_array($request->pagos)) {
            foreach ($request->pagos as $pago) {
                $factura->pagos()->create([
                    'monto'       => $pago['monto']       ?? 0,
                    'fecha'       => $pago['fecha'],
                    'moneda'      => $pago['moneda']      ?? 'PEN',
                    'tipo_cambio' => $pago['tipo_cambio'] ?? 1.0000,
                    'notas'       => $pago['notas']       ?? null,
                ]);
            }
        }

        $factura->load(['almacenajes', 'salidas', 'pagos']);
        $factura->calcularTotal();

        // Estado: usar el enviado por el usuario si existe; si no, auto-calcular
        if ($request->filled('estado_factura')) {
            $factura->estado_factura = $request->estado_factura;
        } else {
            $factura->calcularEstadoFactura();
        }

        $factura->save();

        return redirect()->route('facturas.index')->with('success', 'Factura creada exitosamente.');
    }

    public function edit(Factura $factura)
    {
        abort_if($factura->id_usuario_creador !== Auth::id(), 403, 'No tienes permiso para acceder a esta factura.');

        $clientes = Cliente::where('estado', 1)->get();

        $factura->load(['almacenajes', 'salidas', 'pagos']);

        return view('facturas.edit', compact('factura', 'clientes'));
    }

    public function update(StoreFacturaRequest $request, Factura $factura)
    {
        abort_if($factura->id_usuario_creador !== Auth::id(), 403, 'No tienes permiso para actualizar esta factura.');

        $factura->update($request->validated());

        // Reemplazar almacenajes
        $factura->almacenajes()->delete();
        if ($request->has('almacenajes') && is_array($request->almacenajes)) {
            foreach ($request->almacenajes as $almacenaje) {
                if (isset($almacenaje['monto_original']) && $almacenaje['monto_original'] > 0) {
                    $moneda     = $almacenaje['moneda'] ?? 'PEN';
                    $tipoCambio = isset($almacenaje['tipo_cambio']) ? floatval($almacenaje['tipo_cambio']) : 1.0000;
                    $factura->almacenajes()->create([
                        'fecha_inicio'   => $almacenaje['fecha_inicio'],
                        'fecha_fin'      => $almacenaje['fecha_fin'],
                        'moneda'         => $moneda,
                        'tipo_cambio'    => $tipoCambio,
                        'monto_original' => floatval($almacenaje['monto_original']),
                        'monto_base'     => floatval($almacenaje['monto_base']),
                    ]);
                }
            }
        }

        // Reemplazar salidas
        $factura->salidas()->delete();
        if ($request->has('salidas') && is_array($request->salidas)) {
            foreach ($request->salidas as $i => $salida) {
                $factura->salidas()->create([
                    'nro_salida'           => $salida['nro_salida']         ?? ($i + 1),
                    'costo_sal_balanza'    => $salida['costo_sal_balanza']    ?? 0,
                    'costo_sal_zofra'      => $salida['costo_sal_zofra']      ?? 0,
                    'costo_sal_formato'    => $salida['costo_sal_formato']    ?? 0,
                    'costo_sal_carga'      => $salida['costo_sal_carga']      ?? 0,
                    'costo_sal_hora_extra' => $salida['costo_sal_hora_extra'] ?? 0,
                    'costo_sal_tramite'    => $salida['costo_sal_tramite']    ?? 0,
                ]);
            }
        }

        // Reemplazar pagos
        $factura->pagos()->delete();
        if ($request->has('pagos') && is_array($request->pagos)) {
            foreach ($request->pagos as $pago) {
                $factura->pagos()->create([
                    'monto'       => $pago['monto']       ?? 0,
                    'fecha'       => $pago['fecha'],
                    'moneda'      => $pago['moneda']      ?? 'PEN',
                    'tipo_cambio' => $pago['tipo_cambio'] ?? 1.0000,
                    'notas'       => $pago['notas']       ?? null,
                ]);
            }
        }

        $factura->load(['almacenajes', 'salidas', 'pagos']);
        $factura->calcularTotal();

        // Estado: usar el enviado por el usuario si existe; si no, auto-calcular
        if ($request->filled('estado_factura')) {
            $factura->estado_factura = $request->estado_factura;
        } else {
            $factura->calcularEstadoFactura();
        }

        $factura->save();

        return redirect()->route('facturas.index')->with('success', 'Factura actualizada correctamente.');
    }

    public function show(Factura $factura)
    {
        abort_if($factura->id_usuario_creador !== Auth::id(), 403, 'No tienes permiso para ver esta factura.');

        $factura->load(['almacenajes', 'salidas', 'pagos']);

        return view('facturas.show', compact('factura'));
    }

    public function destroy(Factura $factura)
    {
        abort_if($factura->id_usuario_creador !== Auth::id(), 403, 'No tienes permiso para eliminar esta factura.');

        $factura->delete(); // Soft Delete

        return redirect()->route('facturas.index')->with('success', 'Factura eliminada correctamente.');
    }

    public function streamPdf(Factura $factura)
    {
        abort_if($factura->id_usuario_creador !== Auth::id(), 403, 'No tienes permiso para imprimir esta factura.');

        $factura->load(['almacenajes', 'salidas', 'pagos']);

        $monedaAlmacenaje       = $factura->almacenajes->first()->moneda ?? 'PEN';
        $incluirAlmacenajeEnTotal = ($monedaAlmacenaje === 'PEN');

        $subtotalIngreso = $factura->costo_ing_balanza + $factura->costo_ing_zofra
                         + $factura->costo_ing_formato + $factura->costo_ing_descarga
                         + $factura->costo_ing_hora_extra + $factura->costo_ing_tramite
                         + $factura->costo_ing_tarja;

        // Subtotal salida: nueva tabla o legacy
        if ($factura->salidas->count() > 0) {
            $subtotalSalida = $factura->salidas->sum('subtotal');
        } else {
            $subtotalSalida = $factura->costo_sal_balanza + $factura->costo_sal_zofra
                            + $factura->costo_sal_formato + $factura->costo_sal_carga
                            + $factura->costo_sal_hora_extra + $factura->costo_sal_tramite;
        }

        $totalReal = $subtotalIngreso + $subtotalSalida;
        if ($incluirAlmacenajeEnTotal) {
            $totalReal += $factura->costo_ing_almacenaje;
        }

        $pdf = Pdf::loadView('facturas.pdf', [
            'factura'                 => $factura,
            'subtotalIngreso'         => $subtotalIngreso,
            'subtotalSalida'          => $subtotalSalida,
            'totalReal'               => $totalReal,
            'incluirAlmacenajeEnTotal'=> $incluirAlmacenajeEnTotal
        ]);

        $pdf->setPaper('letter', 'portrait');

        $nombreArchivo = $this->nombreArchivoSeguro('Factura-' . ($factura->nro_ingreso ?: $factura->id_factura));
        return $pdf->stream($nombreArchivo . '.pdf');
    }

    public function generateMultiplePdf(Request $request)
    {
        $facturaIds = json_decode($request->input('factura_ids'), true);
        
        if (empty($facturaIds)) {
            return redirect()->route('facturas.index')->with('error', 'No se seleccionaron facturas.');
        }

        // Obtener facturas en el orden de selección
        $facturasOrdenadas = [];
        foreach ($facturaIds as $id) {
            $factura = Factura::with(['cliente', 'almacenajes', 'salidas', 'pagos'])->find($id);
            if ($factura && $factura->id_usuario_creador === Auth::id()) {
                $monedaAlmacenaje       = $factura->almacenajes->first()->moneda ?? 'PEN';
                $incluirAlmacenajeEnTotal = ($monedaAlmacenaje === 'PEN');

                $subtotalIngreso = $factura->costo_ing_balanza + $factura->costo_ing_zofra
                                 + $factura->costo_ing_formato + $factura->costo_ing_descarga
                                 + $factura->costo_ing_hora_extra + $factura->costo_ing_tramite
                                 + $factura->costo_ing_tarja;

                // Subtotal salida: nueva tabla o legacy
                if ($factura->salidas->count() > 0) {
                    $subtotalSalida = $factura->salidas->sum('subtotal');
                } else {
                    $subtotalSalida = $factura->costo_sal_balanza + $factura->costo_sal_zofra
                                    + $factura->costo_sal_formato + $factura->costo_sal_carga
                                    + $factura->costo_sal_hora_extra + $factura->costo_sal_tramite;
                }
                
                // Total real (incluye almacenaje solo si es PEN)
                $totalReal = $subtotalIngreso + $subtotalSalida;
                if ($incluirAlmacenajeEnTotal) {
                    $totalReal += $factura->costo_ing_almacenaje;
                }

                $facturasOrdenadas[] = [
                    'factura' => $factura,
                    'subtotalIngreso' => $subtotalIngreso,
                    'subtotalSalida' => $subtotalSalida,
                    'totalReal' => $totalReal,
                    'incluirAlmacenajeEnTotal' => $incluirAlmacenajeEnTotal
                ];
            }
        }

        // Agrupar facturas en páginas (4 por página)
        $pages = collect($facturasOrdenadas)->chunk(4);

        // Generar PDF
        $pdf = Pdf::loadView('facturas.pdf-multiple', [
            'pages' => $pages
        ]);

        $pdf->setPaper('A4', 'portrait');
        
        $nombreArchivo = $this->nombreArchivoSeguro('facturas-multiple-' . date('Y-m-d-His'));
        return $pdf->stream($nombreArchivo . '.pdf');
    }

    /**
     * Sanitiza un texto para usarlo como nombre de archivo,
     * eliminando caracteres inválidos en HTTP y sistemas de archivos.
     */
    private function nombreArchivoSeguro(string $texto): string
    {
        return str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', $texto);
    }

    public function bulkUpdateEstado(Request $request)
    {
        $request->validate([
            'factura_ids'    => 'required|json',
            'estado_factura' => 'required|in:CANCELADO,PENDIENTE',
        ]);

        $ids = json_decode($request->input('factura_ids'), true);

        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'No se seleccionaron facturas.'], 422);
        }

        $updated = Factura::whereIn('id_factura', $ids)
            ->where('id_usuario_creador', Auth::id())
            ->update(['estado_factura' => $request->estado_factura]);

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'message' => "{$updated} factura(s) marcadas como {$request->estado_factura}."
        ]);
    }
}
