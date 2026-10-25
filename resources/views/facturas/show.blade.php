@php
$pagado = $factura->pagos->sum('monto_pen');
$saldo = max(0, $factura->monto_total_calculado - $pagado);
$subtotalIngreso = collect(config('facturacion.ingreso'))->keys()->sum(fn ($key) => (float) $factura->{'costo_ing_'.$key});
$subtotalSalida = $factura->salidas->isNotEmpty()
    ? $factura->salidas->sum('subtotal')
    : collect(config('facturacion.salida'))->keys()->sum(fn ($key) => (float) $factura->{'costo_sal_'.$key});
@endphp
<x-app-layout>
    <div x-data="detailContext">
    <div class="page-head" x-ref="pageHead">
        <div><h1>Factura #{{ $factura->id_factura }}</h1><p class="subtitle">Ingreso {{ $factura->nro_ingreso ?: '—' }} · {{ $factura->cliente?->nombre_cliente }} · {{ $factura->fecha_emision }}</p></div>
        <div class="actions"><a class="btn" href="{{ route('facturas.index') }}"><x-icon name="back"/> Volver</a><a class="btn" target="_blank" rel="noopener" href="{{ route('facturas.pdf',$factura) }}"><x-icon name="file"/> Vista PDF</a><a class="btn primary" href="{{ route('facturas.edit',$factura) }}"><x-icon name="edit"/> Editar factura</a></div>
    </div>

    <div class="context-dock invoice-context" x-cloak x-show="contextVisible" x-transition.opacity data-testid="detail-context">
        <div class="context-inner">
            <div class="context-id">
                <div class="context-icon"><x-icon name="file"/></div>
                <div style="min-width:0">
                    <strong>Factura #{{ $factura->id_factura }}</strong>
                    <div class="context-meta">{{ $factura->cliente?->nombre_cliente }} · {{ $factura->nro_ingreso ?: 'Sin N° ingreso' }}</div>
                </div>
            </div>
            <div class="context-metrics">
                <span class="context-metric">Total <strong>S/ {{ number_format($factura->monto_total_calculado,2) }}</strong></span>
                <span class="context-metric">Saldo <strong>S/ {{ number_format($saldo,2) }}</strong></span>
                <span class="badge {{ $factura->estado_factura==='CANCELADO'?'good':'warn' }}">{{ $factura->estado_factura }}</span>
            </div>
            <div class="context-actions">
                <a class="btn" href="{{ route('facturas.index') }}"><x-icon name="back"/> Volver</a>
                <a class="btn" target="_blank" rel="noopener" href="{{ route('facturas.pdf',$factura) }}"><x-icon name="file"/> PDF</a>
                <a class="btn primary" href="{{ route('facturas.edit',$factura) }}"><x-icon name="edit"/> Editar</a>
            </div>
        </div>
    </div>

    @php
    $cards = [
        ['Importe total','S/ '.number_format($factura->monto_total_calculado,2),'Moneda base PEN','dollar'],
        ['Pagado','S/ '.number_format($pagado,2),$factura->pagos->count().' movimiento(s)','check'],
        ['Saldo pendiente','S/ '.number_format($saldo,2),'Saldo calculado','clock'],
    ];
    @endphp
    <div class="statgrid">
        @foreach($cards as [$label,$value,$help,$icon])<section class="card stat"><div><label>{{ $label }}</label><strong>{{ $value }}</strong><small>{{ $help }}</small></div><div class="stat-icon"><x-icon :name="$icon"/></div></section>@endforeach
        <section class="card stat"><div><label>Estado</label><strong class="status-stat"><span class="badge {{ $factura->estado_factura==='CANCELADO'?'good':'warn' }}">{{ $factura->estado_factura }}</span></strong><small>{{ $factura->estado_manual ? 'Manual' : 'Automático' }}</small></div><div class="stat-icon"><x-icon name="file"/></div></section>
    </div>

    <div class="tabs-large"><a class="active" href="#resumen">Resumen y servicios</a>@role('ROL_ADMIN')<a href="{{ route('auditoria.index',['id_factura'=>$factura->id_factura]) }}">Historial de cambios</a>@endrole</div>

    <div id="resumen" class="grid2 detail-top">
        <section class="card"><div class="card-h"><h2>Información general</h2></div><div class="card-b"><div class="info-grid detail-info">
            @foreach([['Cliente',$factura->cliente?->nombre_cliente],['RUC',$factura->cliente?->ruc_cliente],['Fecha',$factura->fecha_emision],['Nro. ingreso',$factura->nro_ingreso ?: '—'],['MIC / DTA',$factura->mic_referencia ?: '—'],['Bultos',$factura->cant_bulto]] as [$label,$value])<div class="item"><label>{{ $label }}</label><strong>{{ $value }}</strong></div>@endforeach
        </div></div></section>
        <section class="card"><div class="card-h"><h2>Estado y control</h2></div><div class="card-b"><div class="lineitem"><span>Estado del sistema</span><b>{{ $factura->estado_sistema?'Activo':'Inactivo' }}</b></div><div class="lineitem"><span>Estado de factura</span><b>{{ $factura->estado_factura }}</b></div><div class="lineitem"><span>Creado por</span><b>{{ $factura->usuario?->nombre }}</b></div><div class="lineitem"><span>Fecha de creación</span><b>{{ $factura->created_at }}</b></div><div class="lineitem"><span>Última modificación</span><b>{{ $factura->updated_at }}</b></div></div></section>
    </div>

    <div class="costcards detail-costs">
        <section class="card"><div class="card-h"><h2>Costos de ingreso</h2><span class="badge blue">{{ count(config('facturacion.ingreso')) }} conceptos</span></div><div class="card-b">@foreach(config('facturacion.ingreso') as $key=>$label)<div class="lineitem"><span>{{ $label }}</span><strong>S/ {{ number_format($factura->{'costo_ing_'.$key},2) }}</strong></div>@endforeach<div class="lineitem detail-subtotal"><span>Subtotal ingreso</span><strong>S/ {{ number_format($subtotalIngreso,2) }}</strong></div></div></section>
        <section class="card"><div class="card-h"><h2>Costos de salida</h2><span class="badge good">{{ $factura->salidas->count() }} salida(s)</span></div><div class="card-b">
            @forelse($factura->salidas as $index=>$salida)<div class="subtle-box detail-exit"><b>Salida {{ $salida->nro_salida ?: $index+1 }}</b>@foreach(config('facturacion.salida') as $key=>$label)<div class="lineitem"><span>{{ $label }}</span><strong>S/ {{ number_format($salida->{'costo_sal_'.$key},2) }}</strong></div>@endforeach<div class="lineitem detail-subtotal"><span>Subtotal salida</span><strong>S/ {{ number_format($salida->subtotal,2) }}</strong></div></div>
            @empty<div class="muted">No se registraron salidas múltiples.</div>@foreach(config('facturacion.salida') as $key=>$label)@if($factura->{'costo_sal_'.$key})<div class="lineitem"><span>{{ $label }} (registro anterior)</span><strong>S/ {{ number_format($factura->{'costo_sal_'.$key},2) }}</strong></div>@endif @endforeach @endforelse
            <div class="lineitem"><b>Total salidas</b><strong>S/ {{ number_format($subtotalSalida,2) }}</strong></div>
        </div></section>
    </div>

    <div class="grid2 detail-bottom">
        <section class="card"><div class="card-h"><h2>Pagos adelantados</h2><span class="badge purple">{{ $factura->pagos->count() }}</span></div><div class="card-b">@forelse($factura->pagos as $index=>$pago)<div class="lineitem"><div><b>Pago {{ $index+1 }} · {{ $pago->fecha->format('d/m/Y') }}</b><div class="muted">{{ $pago->moneda }} {{ number_format($pago->monto,2) }} · TC {{ number_format($pago->tipo_cambio,4) }} · {{ $pago->notas ?: 'Sin notas' }}</div></div><strong>S/ {{ number_format($pago->monto_pen,2) }}</strong></div>@empty<div class="muted">No se registraron pagos.</div>@endforelse<div class="lineitem"><b>Total abonado</b><strong>S/ {{ number_format($pagado,2) }}</strong></div><div class="lineitem"><b>Saldo pendiente</b><strong>S/ {{ number_format($saldo,2) }}</strong></div></div></section>
        <section class="card"><div class="card-h"><h2>Almacenaje por períodos</h2><span class="badge warn">{{ $factura->almacenajes->first()?->moneda ?? 'PEN' }}</span></div><div class="card-b">@forelse($factura->almacenajes as $index=>$almacenaje)<div class="lineitem"><span>Período {{ $index+1 }}<div class="muted">{{ $almacenaje->fecha_inicio->format('d/m/Y') }} – {{ $almacenaje->fecha_fin->format('d/m/Y') }}</div></span><strong>{{ $almacenaje->moneda==='USD'?'US$':'S/' }} {{ number_format($almacenaje->monto_original,2) }}</strong></div>@empty<div class="muted">Sin almacenaje registrado.</div>@endforelse<div class="lineitem"><span>Modo de fechas</span><b>{{ $factura->almacenaje_modo_compartido?'Compartido':'Tradicional' }}</b></div><div class="lineitem"><b>Total base en soles</b><strong>S/ {{ number_format($factura->almacenajes->sum('monto_base'),2) }}</strong></div></div></section>
    </div>

    @if($factura->nota)<section class="card detail-notes"><div class="card-h"><h2>Notas</h2></div><div class="card-b">{{ $factura->nota }}</div></section>@endif
    <div class="actions detail-actions">@role('ROL_ADMIN')<a class="btn" href="{{ route('auditoria.index',['id_factura'=>$factura->id_factura]) }}"><x-icon name="clock"/> Auditoría de costos</a>@endrole<form method="POST" action="{{ route('sunat.enviar',$factura->id_factura) }}">@csrf<button class="btn">Procesar SUNAT (prueba)</button></form><form method="POST" action="{{ route('facturas.destroy',$factura) }}" data-confirm="¿Eliminar esta factura? Se conservará mediante eliminación lógica.">@csrf @method('DELETE')<button class="btn red"><x-icon name="trash"/> Eliminar factura</button></form></div>
    </div>
</x-app-layout>
