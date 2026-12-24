<?php

namespace App\Http\Controllers;

use App\Enums\EstadoFactura;
use App\Http\Requests\FacturaIndexRequest;
use App\Http\Requests\StoreFacturaRequest;
use App\Models\Cliente;
use App\Models\Factura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class FacturaController extends Controller
{
    public function __construct(private readonly \App\Services\FacturaService $service) {}
    public function index(FacturaIndexRequest $request)
    {
        $validated = $request->validated();
        $sortBy = $validated['sort_by'] ?? 'todos';
        $sortOrder = ($validated['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $searchTerm = isset($validated['search_term']) ? trim((string) $validated['search_term']) : '';
        $clienteQuery = isset($validated['cliente_query']) ? trim((string) $validated['cliente_query']) : '';
        $desde = $validated['fecha_desde'] ?? null;
        $hasta = $validated['fecha_hasta'] ?? null;

        $query = Factura::with('cliente', 'usuario', 'pagos')
            ->where('tb_facturas.id_usuario_creador', Auth::id())
            ->where('tb_facturas.estado_sistema', 1);

        // Obtener clientes activos para el selector
        $clientes = Cliente::where('estado', 1)
            ->orderBy('nombre_cliente')
            ->get(['id_cliente', 'nombre_cliente', 'ruc_cliente']);

        // Aplicar filtros de búsqueda según el tipo seleccionado
        switch ($sortBy) {
            case 'todos':
                if ($searchTerm !== '') {
                    $like = $this->likePattern($searchTerm);
                    $query->where(function ($q) use ($like, $searchTerm) {
                        $q->whereRaw("tb_facturas.nro_ingreso LIKE ? ESCAPE '!'", [$like])
                            ->orWhereRaw("tb_facturas.mic_referencia LIKE ? ESCAPE '!'", [$like])
                            ->orWhereRaw("tb_facturas.estado_factura LIKE ? ESCAPE '!'", [$like])
                            ->orWhereHas('cliente', fn ($c) => $c
                                ->whereRaw("nombre_cliente LIKE ? ESCAPE '!'", [$like])
                                ->orWhereRaw("ruc_cliente LIKE ? ESCAPE '!'", [$like]));
                        if (ctype_digit($searchTerm)) {
                            $q->orWhere('tb_facturas.id_factura', (int) $searchTerm);
                        }
                    });
                }
                break;

            case 'cliente':
                if ($searchTerm !== '') {
                    $query->where('tb_facturas.id_cliente', (int) $searchTerm);
                } elseif ($clienteQuery !== '') {
                    $like = $this->likePattern($clienteQuery);
                    $query->whereHas('cliente', fn ($c) => $c
                        ->whereRaw("nombre_cliente LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("ruc_cliente LIKE ? ESCAPE '!'", [$like]));
                }
                break;

            case 'nro_ingreso':
                if ($searchTerm !== '') {
                    $query->whereRaw("tb_facturas.nro_ingreso LIKE ? ESCAPE '!'", [$this->likePattern($searchTerm)]);
                }
                break;

            case 'mic_referencia':
                if ($searchTerm !== '') {
                    $query->whereRaw("tb_facturas.mic_referencia LIKE ? ESCAPE '!'", [$this->likePattern($searchTerm)]);
                }
                break;

            case 'estado_factura':
                if ($searchTerm !== '') {
                    $query->where('tb_facturas.estado_factura', $searchTerm);
                }
                break;

            case 'fecha_emision':
            case 'created_at':
                if ($desde && $hasta) {
                    if ($sortBy === 'fecha_emision') {
                        $query->whereBetween('tb_facturas.fecha_emision', [$desde, $hasta]);
                    } else {
                        $query->whereBetween('tb_facturas.created_at', ["{$desde} 00:00:00", "{$hasta} 23:59:59"]);
                    }
                } elseif ($desde) {
                    if ($sortBy === 'fecha_emision') {
                        $query->whereDate('tb_facturas.fecha_emision', '>=', $desde);
                    } else {
                        $query->where('tb_facturas.created_at', '>=', "{$desde} 00:00:00");
                    }
                } elseif ($hasta) {
                    if ($sortBy === 'fecha_emision') {
                        $query->whereDate('tb_facturas.fecha_emision', '<=', $hasta);
                    } else {
                        $query->where('tb_facturas.created_at', '<=', "{$hasta} 23:59:59");
                    }
                } elseif ($searchTerm !== '') {
                    $query->whereDate("tb_facturas.{$sortBy}", $searchTerm);
                }
                break;

            case 'updated_at':
                // Solo ordenamiento por última actualización
                break;
        }

        // Aplicar ordenamiento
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
                $query->orderBy('tb_facturas.created_at', $sortOrder);
                break;
            case 'fecha_emision':
                $query->orderBy('tb_facturas.fecha_emision', $sortOrder);
                break;
            case 'updated_at':
            default:
                $query->orderBy('tb_facturas.updated_at', $sortOrder);
                break;
        }

        $facturas = $query->paginate(10)->withQueryString();
        $estados = EstadoFactura::cases();

        return view('facturas.index', compact('facturas', 'clientes', 'estados'));
    }

    private function likePattern(string $value): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($value));

        return "%{$escaped}%";
    }

    public function create()
    {
        $clientes = Cliente::where('estado', 1)->orderBy('nombre_cliente')->get();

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

        $clientes = Cliente::where('estado', 1)->orWhere('id_cliente', $factura->id_cliente)->orderBy('nombre_cliente')->get();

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
