<?php
namespace App\Http\Controllers;
use App\Models\{Factura, FacturaAuditoria};
use Illuminate\Http\Request;
class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'id_factura' => ['nullable', 'integer', 'min:1'],
            'usuario' => ['nullable', 'integer', 'min:1'],
            'tipo' => ['nullable', 'string', 'max:40'],
            'seccion' => ['nullable', 'string', 'max:40'],
            'campo' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $query = FacturaAuditoria::with(['factura.cliente', 'detalles'])
            ->when($filters['id_factura'] ?? null, fn ($q, $id) => $q->where('id_factura', $id))
            ->when($filters['usuario'] ?? null, fn ($q, $id) => $q->where('id_usuario', $id))
            ->when($filters['tipo'] ?? null, fn ($q, $type) => $q->where('tipo', $type))
            ->when($filters['seccion'] ?? null, fn ($q, $section) => $q->whereHas('detalles', fn ($d) => $d->where('seccion', $section)))
            ->when($filters['campo'] ?? null, fn ($q, $field) => $q->whereHas('detalles', fn ($d) => $d->where('campo', $field)))
            ->when($filters['desde'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['hasta'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('usuario', 'like', "%{$search}%")
                    ->orWhere('tipo', 'like', "%{$search}%")
                    ->orWhere('id_factura', is_numeric($search) ? (int) $search : -1)
                    ->orWhereHas('factura', fn ($f) => $f
                        ->where('nro_ingreso', 'like', "%{$search}%")
                        ->orWhereHas('cliente', fn ($c) => $c->where('nombre_cliente', 'like', "%{$search}%")))
                    ->orWhereHas('detalles', fn ($d) => $d
                        ->where('campo', 'like', "%{$search}%")
                        ->orWhere('seccion', 'like', "%{$search}%"));
            });
        }

        $facturas = Factura::withTrashed()->with('cliente')
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('id_factura', is_numeric($search) ? (int) $search : -1)
                ->orWhere('nro_ingreso', 'like', "%{$search}%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre_cliente', 'like', "%{$search}%"))))
            ->latest('id_factura')->get();

        return view('auditoria.index', [
            'auditorias' => $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30)->withQueryString(),
            'facturas' => $facturas,
        ]);
    }
}
