<?php
namespace App\Http\Controllers;
use App\Models\{Cliente, Factura};
use Illuminate\Support\Facades\Auth;
class DashboardController extends Controller
{
    public function index()
    {
        $facturas = Factura::with(['cliente','pagos'])->where('id_usuario_creador',Auth::id())->where('estado_sistema',1)->latest()->get();
        $stats = ['facturas_dia'=>$facturas->filter(fn($f)=>$f->created_at->isToday() || $f->updated_at->isToday())->count(), 'pendientes_sunat'=>$facturas->where('estado_sunat','Pendiente')->count(), 'clientes_activos'=>Cliente::where('estado',1)->count(), 'ultimas_facturas'=>$facturas->take(5), 'total'=>$facturas->sum('monto_total_calculado'),'saldo'=>$facturas->sum(fn($f)=>max(0,$f->monto_total_calculado-$f->pagos->sum('monto_pen'))),'cantidad'=>$facturas->count()];
        $meses = collect(range(4,0))->map(function ($i) use ($facturas) { $mes=now()->subMonthsNoOverflow($i)->format('Y-m'); return ['mes'=>$mes,'total'=>$facturas->filter(fn($f)=>substr($f->fecha_emision,0,7)===$mes)->sum('monto_total_calculado')]; });
        return view('dashboard',compact('stats','meses'));
    }
}
