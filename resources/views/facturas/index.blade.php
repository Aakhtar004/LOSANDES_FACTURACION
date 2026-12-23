@php
    $currentSortBy = request('sort_by', 'todos');
    $selectedCliente = $currentSortBy === 'cliente' && request()->filled('search_term')
        ? $clientes->firstWhere('id_cliente', (int) request('search_term'))
        : null;
    $initialClienteQuery = $currentSortBy === 'cliente'
        ? ($selectedCliente?->nombre_cliente ?? (string) request('cliente_query', ''))
        : '';
    $initialFechaDesde = request('fecha_desde')
        ?: (in_array($currentSortBy, ['fecha_emision', 'created_at'], true) ? (string) request('search_term', '') : '');
    $initialFechaHasta = (string) request('fecha_hasta', '');
    $filterConfig = [
        'sortBy' => $currentSortBy,
        'searchTerm' => (string) request('search_term', ''),
        'fechaDesde' => $initialFechaDesde,
        'fechaHasta' => $initialFechaHasta,
        'clientes' => $clientes->values()->all(),
        'clienteId' => $selectedCliente ? (string) $selectedCliente->id_cliente : '',
        'clienteQuery' => $initialClienteQuery,
    ];
@endphp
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
        <form method="GET" action="{{ route('facturas.index') }}" class="card-b filterbar" x-data="invoiceFilter(@js($filterConfig))">
            <div class="field">
                <label for="sort_by">Filtrar por</label>
                <select id="sort_by" class="control" name="sort_by" x-model="sortBy" @change="onSortByChange()">
                    @foreach(['todos'=>'Todos los campos','cliente'=>'Cliente','nro_ingreso'=>'Nro. ingreso','mic_referencia'=>'MIC / DTA','estado_factura'=>'Estado factura','fecha_emision'=>'Fecha de emisión','created_at'=>'Fecha de registro','updated_at'=>'Última actualización'] as $key=>$label)
                        <option value="{{ $key }}" @selected($currentSortBy===$key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field wide" x-cloak x-show="isTextMode" x-transition:enter.opacity.duration.150ms x-transition:leave.duration.0ms>
                <label for="search_term" x-text="textLabel">Buscar</label>
                <input class="control" id="search_term" name="search_term" type="search" x-model="searchTerm" :placeholder="textPlaceholder" :disabled="!isTextMode">
            </div>

            <div class="field wide" x-cloak x-show="isClienteMode" x-transition:enter.opacity.duration.150ms x-transition:leave.duration.0ms>
                <label for="cliente_search">Cliente</label>
                <div class="audit-combo" @click.outside="closeClienteMenu()">
                    <input type="hidden" name="search_term" :value="clienteId" :disabled="!isClienteMode || !clienteId">
                    <input type="hidden" name="cliente_query" :value="clienteQuery.trim()" :disabled="!isClienteMode || Boolean(clienteId) || !clienteQuery.trim()">
                    <div class="combo-input-wrap">
                        <input id="cliente_search"
                               type="text"
                               class="control"
                               autocomplete="off"
                               role="combobox"
                               aria-autocomplete="list"
                               aria-controls="cliente-listbox"
                               :aria-expanded="clienteOpen ? 'true' : 'false'"
                               :aria-activedescendant="activeDescendant"
                               x-ref="clienteInput"
                               x-model="clienteQuery"
                               :disabled="!isClienteMode"
                               placeholder="Escribir nombre o RUC del cliente..."
                               @focus="openClienteMenu()"
                               @input="onClienteInput()"
                               @keydown.arrow-down.prevent="moveActive(1)"
                               @keydown.arrow-up.prevent="moveActive(-1)"
                               @keydown.enter="onClienteEnter($event)"
                               @keydown.escape.prevent="closeClienteMenu()">
                        <button type="button" class="combo-clear" x-show="clienteQuery" @click="clearCliente()" aria-label="Limpiar cliente">×</button>
                    </div>
                    <div class="audit-menu" x-cloak x-show="clienteOpen" x-transition.opacity.duration.150ms>
                        <div id="cliente-listbox" class="audit-options" role="listbox" aria-label="Lista de clientes">
                            <template x-for="(cliente, idx) in filteredClientes" :key="cliente.id_cliente">
                                <button type="button"
                                        role="option"
                                        :id="'cliente-opt-' + cliente.id_cliente"
                                        class="audit-option"
                                        :class="{ active: idx === activeIndex || String(cliente.id_cliente) === String(clienteId) }"
                                        :aria-selected="String(cliente.id_cliente) === String(clienteId) ? 'true' : 'false'"
                                        @mouseenter="activeIndex = idx"
                                        @click="selectCliente(cliente)">
                                    <span>
                                        <strong x-text="cliente.nombre_cliente"></strong>
                                        <small x-show="cliente.ruc_cliente" x-text="'RUC: ' + cliente.ruc_cliente"></small>
                                    </span>
                                    <template x-if="String(cliente.id_cliente) === String(clienteId)">
                                        <x-icon name="check"/>
                                    </template>
                                </button>
                            </template>
                            <div class="audit-empty" x-show="filteredClientes.length === 0">No se encontraron clientes.</div>
                        </div>
                        <div class="audit-hint">↑↓ para navegar · Enter para seleccionar · Esc para cerrar</div>
                    </div>
                </div>
            </div>

            <div class="date-range" x-cloak x-show="isDateMode" x-transition:enter.opacity.duration.150ms x-transition:leave.duration.0ms>
                <div class="field">
                    <label for="fecha_desde">Desde</label>
                    <input class="control" id="fecha_desde" name="fecha_desde" type="date" x-model="fechaDesde" :disabled="!isDateMode">
                </div>
                <div class="field">
                    <label for="fecha_hasta">Hasta</label>
                    <input class="control" id="fecha_hasta" name="fecha_hasta" type="date" x-model="fechaHasta" :min="fechaDesde || null" :disabled="!isDateMode">
                </div>
            </div>

            <div class="field" x-cloak x-show="isEstadoMode" x-transition:enter.opacity.duration.150ms x-transition:leave.duration.0ms>
                <label for="estado_factura_filter">Estado</label>
                <select id="estado_factura_filter" name="search_term" class="control" x-model="searchTerm" :disabled="!isEstadoMode">
                    <option value="">-- Todos --</option>
                    @foreach($estados as $estadoItem)
                        <option value="{{ $estadoItem->value }}" @selected($currentSortBy === 'estado_factura' && request('search_term') === $estadoItem->value)>{{ $estadoItem->value }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="sort_order">Orden</label>
                <select name="sort_order" id="sort_order" class="control">
                    <option value="desc">Más recientes</option>
                    <option value="asc" @selected(request('sort_order')==='asc')>Más antiguos</option>
                </select>
            </div>

            <button class="btn primary" type="submit"><x-icon name="search"/> Buscar</button>
            <a class="btn sm" href="{{ route('facturas.index') }}">Limpiar</a>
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
                    <td><span class="badge {{ \App\Enums\EstadoFactura::badgeClassFor($f->estado_factura) }}">{{ $f->estado_factura }}</span></td>
                    <td><div class="row table-actions"><a class="btn sm" href="{{ route('facturas.show',$f) }}" title="Detalle">Ver</a><a class="btn sm" href="{{ route('facturas.edit',$f) }}" title="Editar"><x-icon name="edit"/></a><a class="btn sm" target="_blank" rel="noopener" href="{{ route('facturas.pdf',$f) }}" title="PDF"><x-icon name="file"/></a></div></td>
                </tr>
            @empty<tr><td colspan="9"><div class="empty">No se encontraron facturas con ese criterio.</div></td></tr>@endforelse
        </tbody></table></div>
        <div class="card-b pagination-row"><span class="muted">{{ $facturas->total() }} resultado(s)</span>{{ $facturas->links() }}</div>
    </section>
    <div class="note list-note" x-show="!selectionMode">Activa PDF múltiple o Cambiar estado para iniciar una selección de facturas.</div>
</div>
</x-app-layout>
