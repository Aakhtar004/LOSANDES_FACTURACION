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
    public function __construct(private readonly \App\Services\FacturaService $service) {}
    public function index(Request $request)
    {
        $query = Factura::with('cliente', 'usuario', 'pagos')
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
                case 'todos':
                    $query->where(fn ($q) => $q->where('nro_ingreso', 'like', "%{$searchTerm}%")->orWhere('mic_referencia', 'like', "%{$searchTerm}%")->orWhere('id_factura', $searchTerm)->orWhere('estado_factura', 'like', "%{$searchTerm}%")->orWhereHas('cliente', fn ($c) => $c->where('nombre_cliente', 'like', "%{$searchTerm}%")));
                    break;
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
        $sortOrder = $request->get('sort_order') === 'asc' ? 'asc' : 'desc';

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

        $facturas = $query->paginate(10)->withQueryString();

        return view('facturas.index', compact('facturas', 'clientes'));
    }

    public function create()
    {
        $clientes = Cliente::where('estado', 1)->get();

        return view('facturas.create', compact('clientes'));
    }

    public function store(StoreFacturaRequest $request)
    {
        $factura = $this->service->guardar($request->validated());
        return redirect()->route('facturas.show', $factura)->with('success', 'Factura creada exitosamente.')->with('draft_saved', 'new');
    }

    public function edit(Factura $factura)
    {
        abort_if((int) $factura->id_usuario_creador !== (int) Auth::id(), 403, 'No tienes permiso para acceder a esta factura.');

        $clientes = Cliente::where('estado', 1)->orWhere('id_cliente', $factura->id_cliente)->get();

        $factura->load(['almacenajes', 'salidas', 'pagos']);

        return view('facturas.edit', compact('factura', 'clientes'));
    }

    public function update(StoreFacturaRequest $request, Factura $factura)
    {
        abort_if((int) $factura->id_usuario_creador !== (int) Auth::id(), 403, 'No tienes permiso para actualizar esta factura.');

        $factura = $this->service->guardar($request->validated(), $factura);
        return redirect()->route('facturas.show', $factura)->with('success', 'Factura actualizada correctamente.')->with('draft_saved', (string)$factura->id_factura);
    }

    public function show(Factura $factura)
    {
        abort_if((int) $factura->id_usuario_creador !== (int) Auth::id(), 403, 'No tienes permiso para ver esta factura.');

        $factura->load(['almacenajes', 'salidas', 'pagos']);

        return view('facturas.show', compact('factura'));
    }

    public function destroy(Factura $factura)
    {
        abort_if((int) $factura->id_usuario_creador !== (int) Auth::id(), 403, 'No tienes permiso para eliminar esta factura.');

        \Illuminate\Support\Facades\DB::transaction(function () use ($factura) {
            $antes = $this->service->snapshot($factura);
            $factura->delete();
            $this->service->registrar($factura, $antes, 'Eliminación');
        });

        return redirect()->route('facturas.index')->with('success', 'Factura eliminada correctamente.');
    }

    public function streamPdf(Factura $factura)
    {
        abort_if((int) $factura->id_usuario_creador !== (int) Auth::id(), 403, 'No tienes permiso para imprimir esta factura.');

        $factura->load(['almacenajes', 'salidas', 'pagos']);

        $monedaAlmacenaje       = $factura->almacenajes->first()->moneda ?? 'PEN';
        $incluirAlmacenajeEnTotal = ($monedaAlmacenaje === 'PEN');

        $subtotalIngreso = $factura->costo_ing_balanza + $factura->costo_ing_zofra
                         + $factura->costo_ing_formato + $factura->costo_ing_descarga
                         + $factura->costo_ing_hora_extra + $factura->costo_ing_tramite
                         + $factura->costo_ing_tarja + $factura->costo_ing_rampa + $factura->costo_ing_montacarga;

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

        $pdf->setPaper('A4', 'portrait');

        $nombreArchivo = $this->nombreArchivoSeguro('Factura-' . ($factura->nro_ingreso ?: $factura->id_factura));
        return $pdf->stream($nombreArchivo . '.pdf');
    }

    public function generateMultiplePdf(\App\Http\Requests\FacturaLoteRequest $request)
    {
        $facturaIds = json_decode($request->input('factura_ids'), true);
        
        if (empty($facturaIds)) {
            return redirect()->route('facturas.index')->with('error', 'No se seleccionaron facturas.');
        }

        // Obtener facturas en el orden de selección
        $facturasOrdenadas = [];
        foreach ($facturaIds as $id) {
            $factura = Factura::with(['cliente', 'almacenajes', 'salidas', 'pagos'])->find($id);
            if ($factura && (int) $factura->id_usuario_creador === (int) Auth::id()) {
                $monedaAlmacenaje       = $factura->almacenajes->first()->moneda ?? 'PEN';
                $incluirAlmacenajeEnTotal = ($monedaAlmacenaje === 'PEN');

                $subtotalIngreso = $factura->costo_ing_balanza + $factura->costo_ing_zofra
                                 + $factura->costo_ing_formato + $factura->costo_ing_descarga
                                 + $factura->costo_ing_hora_extra + $factura->costo_ing_tramite
                                 + $factura->costo_ing_tarja + $factura->costo_ing_rampa + $factura->costo_ing_montacarga;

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

    public function bulkUpdateEstado(\App\Http\Requests\FacturaLoteRequest $request)
    {
        $ids = json_decode($request->input('factura_ids'), true);

        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'No se seleccionaron facturas.'], 422);
        }

        $updated = \Illuminate\Support\Facades\DB::transaction(function () use ($ids, $request) {
            $facturas = Factura::whereIn('id_factura', $ids)->where('id_usuario_creador', Auth::id())->lockForUpdate()->get();
            foreach ($facturas as $factura) {
                $antes = $this->service->snapshot($factura);
                $factura->estado_factura = $request->estado_factura;
                $factura->estado_manual = true;
                $factura->save();
                $this->service->registrar($factura, $antes, 'Estado masivo');
            }
            return $facturas->count();
        });

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'message' => "{$updated} factura(s) marcadas como {$request->estado_factura}."
        ]);
    }
}
