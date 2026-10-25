@php
$selectedFactura = $facturas->firstWhere('id_factura', (int) request('id_factura'));
$selectedLabel = $selectedFactura ? '#'.$selectedFactura->id_factura.' · '.($selectedFactura->nro_ingreso ?: 'Sin ingreso') : 'Todas las facturas';
@endphp
<x-app-layout>
    <div class="page-head"><div><h1>Auditoría de costos</h1><p class="subtitle">Quién, cuándo y qué se modificó en cada documento.</p></div><span class="badge blue">Solo lectura · Administrador</span></div>
    <section class="card" data-testid="audit-page" x-data="auditFilter(@js($selectedLabel))" @keydown.escape.window="open=false">
        <form method="GET" x-ref="form" class="card-h audit-toolbar">
            <div><h2>Historial de modificaciones</h2><span class="muted audit-count">{{ $auditorias->total() }} cambio(s) encontrado(s)</span></div>
            <div class="audit-filter" data-testid="audit-filters">
                <div class="field audit-query"><label for="audit-q">Buscar</label><input id="audit-q" class="control" name="q" value="{{ request('q') }}" placeholder="Ingreso, cliente o factura..."></div>
                <label for="auditComboToggle" class="muted">Factura</label>
                <div class="audit-combo" @click.outside="open=false">
                    <input type="hidden" name="id_factura" value="{{ request('id_factura') }}" x-ref="invoice">
                    <button type="button" id="auditComboToggle" class="control audit-toggle" aria-haspopup="listbox" :aria-expanded="open" @click="open=!open"><span x-text="label"></span><span aria-hidden="true">⌄</span></button>
                    <div class="audit-menu" x-cloak x-show="open" x-transition>
                        <div class="audit-searchbox"><x-icon name="search"/><input type="search" autocomplete="off" aria-label="Buscar factura, ingreso o cliente" placeholder="Buscar factura, ingreso o cliente..." x-model="query" @keydown.enter.prevent="$refs.firstOption?.click()"></div>
                        <div class="audit-options" role="listbox">
                            <button type="button" class="audit-option" x-ref="firstOption" x-show="matches('Todas las facturas')" @click="choose('','Todas las facturas')"><strong>Todas las facturas</strong></button>
                            @foreach($facturas as $f)
                                @php $optionText = '#'.$f->id_factura.' · '.($f->nro_ingreso ?: 'Sin ingreso').' · '.($f->cliente?->nombre_cliente ?: 'Sin cliente'); @endphp
                                <button type="button" class="audit-option {{ (int)request('id_factura')===$f->id_factura?'active':'' }}" x-show="matches(@js($optionText))" @click="choose(@js((string)$f->id_factura),@js($optionText))"><span><strong>#{{ $f->id_factura }} · {{ $f->nro_ingreso ?: 'Sin ingreso' }}</strong><small>{{ $f->cliente?->nombre_cliente }}</small></span>@if((int)request('id_factura')===$f->id_factura)<x-icon name="check"/>@endif</button>
                            @endforeach
                        </div>
                        <div class="audit-hint">Escribe para filtrar · Enter para seleccionar · Esc para cerrar</div>
                    </div>
                </div>
                <select class="control" name="tipo" aria-label="Tipo de operación">
                    <option value="">Todos los tipos</option>
                    @foreach(['Creación','Actualización','Eliminación','Estado masivo'] as $tipo)<option value="{{ $tipo }}" @selected(request('tipo') === $tipo)>{{ $tipo }}</option>@endforeach
                </select>
                <input class="control" type="date" name="desde" aria-label="Desde" value="{{ request('desde') }}">
                <input class="control" type="date" name="hasta" aria-label="Hasta" value="{{ request('hasta') }}">
                <button class="btn primary" data-testid="audit-filter-submit"><x-icon name="search"/> Filtrar</button><a class="btn sm" href="{{ route('auditoria.index') }}">Limpiar</a>
            </div>
        </form>
        <div class="card-b">
            @forelse($auditorias as $audit)
                <article class="audit-item" data-testid="audit-event"><div class="audit-rail"><div class="audit-dot"></div></div><div class="audit-content"><h3>Factura #{{ $audit->id_factura }} · {{ $audit->tipo }}</h3><p>{{ $audit->usuario }} · {{ $audit->created_at?->format('Y-m-d H:i:s') }}</p>
                    @if($audit->motivo)<p class="muted">Motivo: {{ $audit->motivo }}</p>@endif
                    @forelse($audit->detalles as $detalle)
                        <details data-testid="audit-detail"><summary>{{ ucfirst($detalle->accion) }} · {{ str_replace('_',' ', $detalle->seccion) }} · {{ str_replace('_',' ', $detalle->campo) }}</summary><div class="audit-diff"><del><pre>{{ is_scalar($detalle->valor_anterior) ? ($detalle->valor_anterior ?? '—') : json_encode($detalle->valor_anterior, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></del><ins><pre>{{ is_scalar($detalle->valor_nuevo) ? ($detalle->valor_nuevo ?? '—') : json_encode($detalle->valor_nuevo, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></ins></div></details>
                    @empty
                        @foreach(array_unique(array_merge(array_keys($audit->antes ?? []),array_keys($audit->despues ?? []))) as $campo)
                            @if(($audit->antes[$campo] ?? null) != ($audit->despues[$campo] ?? null))
                                <details data-testid="audit-detail"><summary>{{ str_replace('_',' ',$campo) }}</summary><div class="audit-diff"><del><pre>{{ is_array($audit->antes[$campo] ?? null)?json_encode($audit->antes[$campo],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE):($audit->antes[$campo] ?? '—') }}</pre></del><ins><pre>{{ is_array($audit->despues[$campo] ?? null)?json_encode($audit->despues[$campo],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE):($audit->despues[$campo] ?? '—') }}</pre></div></details>
                            @endif
                        @endforeach
                    @endforelse
                </div></article>
            @empty<div class="empty">Sin cambios registrados. El historial detallado comienza al instalar esta versión.</div>@endforelse
            {{ $auditorias->links() }}
        </div>
    </section>
    <div class="note list-note">El historial es inmutable desde la aplicación y se registra dentro de la misma transacción que modifica cada factura.</div>
</x-app-layout>
