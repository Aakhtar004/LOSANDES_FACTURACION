@php
$selectedFactura = $facturas->firstWhere('id_factura', (int) request('id_factura'));
$selectedLabel = $selectedFactura ? '#'.$selectedFactura->id_factura.' · '.($selectedFactura->nro_ingreso ?: 'Sin ingreso') : 'Todas las facturas';
@endphp
<x-app-layout>
    <div class="page-head"><div><h1>Auditoría de costos</h1><p class="subtitle">Quién, cuándo y qué se modificó en cada documento.</p></div><span class="badge blue">Solo lectura · Administrador</span></div>
    <section class="card" x-data="auditFilter(@js($selectedLabel))" @keydown.escape.window="open=false">
        <form method="GET" x-ref="form" class="card-h audit-toolbar">
            <div><h2>Historial de modificaciones</h2><span class="muted audit-count">{{ $auditorias->total() }} cambio(s) encontrado(s)</span></div>
            <div class="audit-filter">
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
                <button class="btn primary"><x-icon name="search"/> Filtrar</button><a class="btn sm" href="{{ route('auditoria.index') }}">Limpiar</a>
            </div>
        </form>
        <div class="card-b">
            @forelse($auditorias as $audit)
                <article class="audit-item"><div class="audit-rail"><div class="audit-dot"></div></div><div class="audit-content"><h3>Factura #{{ $audit->id_factura }} · {{ $audit->tipo }}</h3><p>{{ $audit->usuario }} · {{ $audit->created_at }}</p>
                    @foreach(array_unique(array_merge(array_keys($audit->antes),array_keys($audit->despues))) as $campo)
                        @if(($audit->antes[$campo] ?? null) != ($audit->despues[$campo] ?? null))
                            <details><summary>{{ str_replace('_',' ',$campo) }}</summary><div class="audit-diff"><del><pre>{{ is_array($audit->antes[$campo] ?? null)?json_encode($audit->antes[$campo],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE):($audit->antes[$campo] ?? '—') }}</pre></del><ins><pre>{{ is_array($audit->despues[$campo] ?? null)?json_encode($audit->despues[$campo],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE):($audit->despues[$campo] ?? '—') }}</pre></ins></div></details>
                        @endif
                    @endforeach
                </div></article>
            @empty<div class="empty">Sin cambios registrados. El historial detallado comienza al instalar esta versión.</div>@endforelse
            {{ $auditorias->links() }}
        </div>
    </section>
    <div class="note list-note">El historial es inmutable desde la aplicación y se registra dentro de la misma transacción que modifica cada factura.</div>
</x-app-layout>
