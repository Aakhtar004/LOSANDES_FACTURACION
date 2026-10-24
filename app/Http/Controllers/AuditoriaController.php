<?php
namespace App\Http\Controllers;
use App\Models\{Factura, FacturaAuditoria};
use Illuminate\Http\Request;
class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $query = FacturaAuditoria::with('factura.cliente')->latest('id');
        if ($request->filled('id_factura')) $query->where('id_factura', $request->integer('id_factura'));
        $search = trim((string)$request->input('q', ''));
        $facturas = Factura::withTrashed()->with('cliente')->when($search, fn ($q) => $q->where(fn ($q) => $q->where('id_factura', $search)->orWhere('nro_ingreso','like',"%$search%")->orWhereHas('cliente', fn ($c) => $c->where('nombre_cliente','like',"%$search%"))))->latest('id_factura')->limit(100)->get();
        return view('auditoria.index', ['auditorias'=>$query->paginate(30)->withQueryString(), 'facturas'=>$facturas]);
    }
}
