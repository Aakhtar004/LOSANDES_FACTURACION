<x-app-layout>
    <section class="corporate-hero">
        <div class="corporate-hero-content">
            <span class="hero-eyebrow">LOS ANDES DE AMÉRICA E.I.R.L.</span>
            <h2>Operación logística, en una sola vista.</h2>
            <p>{{ config('branding.institutional_name') }} · Control de facturación interna</p>
            <div class="hero-tags"><span>Ingreso y salida</span><span>Almacenaje</span><span>Pagos y saldos</span><span>Auditoría</span></div>
        </div>
    </section>
    <div class="page-head">
        <div><h1>Panel de control</h1><p class="subtitle">Resumen de los movimientos y costos logísticos</p></div>
        <div class="actions"><a class="btn primary" href="{{ route('facturas.create') }}"><x-icon name="plus"/> Nueva factura</a><a class="btn" href="{{ route('clientes.create') }}"><x-icon name="users"/> Nuevo cliente</a></div>
    </div>

    @php
        $cards = [
            ['Facturas registradas', $stats['cantidad'], 'Documentos internos', 'file', ''],
            ['Monto facturado', 'S/ '.number_format($stats['total'], 2), 'Incluye almacenaje en PEN', 'dollar', 'good'],
            ['Saldo por cobrar', 'S/ '.number_format($stats['saldo'], 2), 'De facturas registradas', 'clock', 'warn'],
            ['Clientes activos', $stats['clientes_activos'], 'En cartera', 'users', 'purple'],
        ];
    @endphp
    <div class="statgrid">
        @foreach($cards as [$label,$value,$help,$icon,$tone])
            <section class="card stat"><div><label>{{ $label }}</label><strong>{{ $value }}</strong><small>{{ $help }}</small></div><div class="stat-icon {{ $tone }}"><x-icon :name="$icon"/></div></section>
        @endforeach
    </div>

    <div class="split">
        <section class="card">
            <div class="card-h"><div><h2>Facturas recientes</h2><p>Acceso rápido a los últimos registros</p></div><a class="btn sm" href="{{ route('facturas.index') }}">Ver todas</a></div>
            <div class="tablewrap"><table class="data-table"><thead><tr><th>Factura</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th><th></th></tr></thead><tbody>
                @forelse($stats['ultimas_facturas'] as $f)
                    <tr><td><b>#{{ $f->id_factura }}</b><div class="muted">{{ $f->nro_ingreso ?: '—' }}</div></td><td>{{ $f->cliente?->nombre_cliente }}</td><td>{{ $f->fecha_emision }}</td><td><b>S/ {{ number_format($f->monto_total_calculado,2) }}</b></td><td><span class="badge {{ $f->estado_factura==='CANCELADO'?'good':'warn' }}">{{ $f->estado_factura }}</span></td><td><a class="link" href="{{ route('facturas.show',$f) }}">Ver</a></td></tr>
                @empty<tr><td colspan="6"><div class="empty">Todavía no hay facturas.</div></td></tr>@endforelse
            </tbody></table></div>
        </section>
        <section class="card">
            <div class="card-h"><div><h2>Facturación por mes</h2><p>Últimos cinco meses</p></div><span class="badge blue">Datos reales</span></div>
            <div class="card-b">
                @php $maxMes = max(1, (float) $meses->max('total')); @endphp
                <div class="chartbar">
                    @foreach($meses as $mes)<div class="chartcol"><div class="bar" style="height:{{ max(5,round($mes['total']/$maxMes*100)) }}%" title="S/ {{ number_format($mes['total'],2) }}"></div><small>{{ strtoupper(\Carbon\Carbon::createFromFormat('Y-m',$mes['mes'])->translatedFormat('M')) }}</small></div>@endforeach
                </div>
                <div class="separator"></div><div class="note">La gráfica se calcula con las facturas registradas por fecha de emisión.</div>
            </div>
        </section>
    </div>

    <div class="split">
        <section class="card"><div class="card-h"><h2>Actividad de hoy</h2>@role('ROL_ADMIN')<a class="btn sm" href="{{ route('auditoria.index') }}">Ver auditoría</a>@endrole</div><div class="card-b"><div class="lineitem"><span>Facturas creadas o actualizadas</span><b>{{ $stats['facturas_dia'] }}</b></div><div class="lineitem"><span>Pendientes en flujo de prueba SUNAT</span><b>{{ $stats['pendientes_sunat'] }}</b></div><div class="note">El módulo SUNAT conserva su flujo de prueba y no acredita emisión electrónica.</div></div></section>
        <section class="card"><div class="card-h"><h2>Accesos rápidos</h2></div><div class="card-b quick-actions"><a class="btn" href="{{ route('facturas.create') }}"><x-icon name="plus"/> Registrar factura</a><a class="btn" href="{{ route('clientes.create') }}"><x-icon name="users"/> Registrar cliente</a>@role('ROL_ADMIN')<a class="btn" href="{{ route('auditoria.index') }}"><x-icon name="clock"/> Revisar cambios de costos</a>@endrole<a class="btn" href="{{ route('facturas.index') }}"><x-icon name="file"/> Gestionar documentos</a></div></section>
    </div>
</x-app-layout>
