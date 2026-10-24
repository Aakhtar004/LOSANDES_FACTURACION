<x-app-layout>
<div x-data="invoiceList(@js(route('facturas.bulk-estado')))">
    <div class="page-head" x-ref="pageHead">
        <div><h1>Gestión de facturas</h1><p class="subtitle">Consulta, filtra, edita, administra estados e imprime documentos internos.</p></div>
        <div class="actions">
            <button class="btn" type="button" @click="startSelection('pdf')"><x-icon name="file"/> PDF múltiple</button>
            <button type="button" class="btn" @click="startSelection('status')"><x-icon name="check"/> Cambiar estado</button>
            <a class="btn primary" href="{{ route('facturas.create') }}"><x-icon name="plus"/> Nueva factura</a>
        </div>
    </div>

    <div class="context-dock" x-cloak x-show="contextVisible && selectionMode" x-transition.opacity>
        <div class="context-inner">
            <div class="context-id"><div class="context-icon"><x-icon name="file"/></div><div><strong>Gestión de facturas</strong><div class="context-meta">{{ $facturas->total() }} resultado(s) · <span x-text="selected.length"></span> seleccionado(s)</div></div></div>
            <div class="context-metrics"><span class="context-metric">Seleccionadas <strong x-text="selected.length"></strong></span><span class="badge blue">Página {{ $facturas->currentPage() }}</span></div>
            <div class="context-actions"><button class="btn" type="button" @click="exitSelection">Salir</button><button class="btn" type="submit" form="multiple-pdf" :disabled="selectionMode!=='pdf' || !selected.length"><x-icon name="file"/> PDF</button><a class="btn primary" href="{{ route('facturas.create') }}"><x-icon name="plus"/> Nueva</a></div>
        </div>
    </div>

    <form id="multiple-pdf" action="{{ route('facturas.pdf-multiple') }}" method="POST" target="_blank">@csrf<input type="hidden" name="factura_ids" :value="JSON.stringify(selected)"></form>

    <section class="card">
        <form class="card-b filterbar">
            <div class="field wide"><label for="search_term">Buscar</label><input class="control" id="search_term" name="search_term" type="search" value="{{ request('search_term') }}" placeholder="Factura, cliente, ingreso o MIC..."></div>
            <div class="field"><label for="sort_by">Filtrar por</label><select id="sort_by" class="control" name="sort_by">@foreach(['todos'=>'Todos los campos','cliente'=>'Cliente','nro_ingreso'=>'Nro. ingreso','mic_referencia'=>'MIC / DTA','estado_factura'=>'Estado factura','fecha_emision'=>'Fecha de emisión','created_at'=>'Fecha de registro','updated_at'=>'Última actualización'] as $key=>$label)<option value="{{ $key }}" @selected(request('sort_by','todos')===$key)>{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="sort_order">Orden</label><select name="sort_order" id="sort_order" class="control"><option value="desc">Más recientes</option><option value="asc" @selected(request('sort_order')==='asc')>Más antiguos</option></select></div>
            <button class="btn primary"><x-icon name="search"/> Buscar</button><a class="btn sm" href="{{ route('facturas.index') }}">Limpiar</a>
        </form>
        <div class="bulk-strip" x-cloak x-show="selectionMode" x-transition.opacity>
            <span class="muted"><span x-text="selected.length"></span> seleccionada(s)</span>
            <template x-if="selectionMode==='status'">
                <div class="row">
                    <select class="control" x-model="estado" aria-label="Nuevo estado"><option>CANCELADO</option><option>PENDIENTE</option></select>
                    <button class="btn primary" type="button" @click="apply" :disabled="!selected.length || busy"><x-icon name="check"/><span x-text="busy ? 'Aplicando...' : 'Aplicar estado'"></span></button>
                </div>
            </template>
            <template x-if="selectionMode==='pdf'">
                <button class="btn primary" type="submit" form="multiple-pdf" :disabled="!selected.length"><x-icon name="file"/> Generar PDF</button>
            </template>
            <button class="btn sm" type="button" @click="exitSelection">Cancelar</button>
            <span class="field-error" role="status" x-text="message"></span>
        </div>
        <div class="tablewrap"><table class="data-table"><thead><tr><th><input type="checkbox" class="check" aria-label="Seleccionar página" x-show="selectionMode" :disabled="!selectionMode" @change="selected=$event.target.checked?@js($facturas->pluck('id_factura')->map(fn($id)=>(string)$id)->all()):[]"></th><th>Factura</th><th>Cliente</th><th>Ingreso / MIC</th><th>Fecha</th><th class="tright">Total</th><th class="tright">Saldo</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
            @forelse($facturas as $f)
                <tr>
                    <td><input type="checkbox" class="check" x-show="selectionMode" :disabled="!selectionMode" x-model="selected" value="{{ $f->id_factura }}" aria-label="Seleccionar factura {{ $f->id_factura }}"></td>
                    <td><a class="link" href="{{ route('facturas.show',$f) }}">#{{ $f->id_factura }}</a></td>
                    <td><div class="ellipsis">{{ $f->cliente?->nombre_cliente }}</div></td>
                    <td><b>{{ $f->nro_ingreso ?: '—' }}</b><div class="muted">{{ $f->mic_referencia ?: '—' }}</div></td>
                    <td>{{ $f->fecha_emision }}</td>
                    <td class="tright"><b>S/ {{ number_format($f->monto_total_calculado,2) }}</b></td>
                    <td class="tright">S/ {{ number_format(max(0,$f->monto_total_calculado-$f->pagos->sum('monto_pen')),2) }}</td>
                    <td><span class="badge {{ $f->estado_factura==='CANCELADO'?'good':'warn' }}">{{ $f->estado_factura }}</span></td>
                    <td><div class="row table-actions"><a class="btn sm" href="{{ route('facturas.show',$f) }}" title="Detalle">Ver</a><a class="btn sm" href="{{ route('facturas.edit',$f) }}" title="Editar"><x-icon name="edit"/></a><a class="btn sm" target="_blank" rel="noopener" href="{{ route('facturas.pdf',$f) }}" title="PDF"><x-icon name="file"/></a></div></td>
                </tr>
            @empty<tr><td colspan="9"><div class="empty">No se encontraron facturas con ese criterio.</div></td></tr>@endforelse
        </tbody></table></div>
        <div class="card-b pagination-row"><span class="muted">{{ $facturas->total() }} resultado(s)</span>{{ $facturas->links() }}</div>
    </section>
    <div class="note list-note" x-show="!selectionMode">Activa PDF múltiple o Cambiar estado para iniciar una selección de facturas.</div>
</div>
</x-app-layout>
