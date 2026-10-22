<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Facturas') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{
        selectionMode: sessionStorage.getItem('selectionMode') === 'true',
        statusMode: false,
        selectedFacturas: JSON.parse(sessionStorage.getItem('selectedFacturas') || '[]'),
        init() {
            this.$watch('selectionMode', val => { sessionStorage.setItem('selectionMode', val); if(!val) this.selectedFacturas = []; });
            this.$watch('statusMode', val => { if(!val) this.selectedFacturas = []; });
            this.$watch('selectedFacturas', val => sessionStorage.setItem('selectedFacturas', JSON.stringify(val)));
        },
        sortBy: '{{ request('sort_by', 'updated_at') }}',
        sortOrder: '{{ request('sort_order', 'desc') }}',
        searchTerm: '{{ request('search_term', '') }}',
        filterActive: {{ request()->has('sort_by') && request()->filled('search_term') ? 'true' : 'false' }},
        clienteSearch: '{{ request('sort_by') === 'cliente' && request()->filled('search_term') ? ($clientes->where('id_cliente', request('search_term'))->first()->nombre_cliente ?? '') : '' }}',
        showClienteDropdown: false,
        toggleSelection(id) {
            const index = this.selectedFacturas.indexOf(id);
            if (index > -1) this.selectedFacturas.splice(index, 1);
            else this.selectedFacturas.push(id);
        },
        isSelected(id) { return this.selectedFacturas.includes(id); },
        showClienteSelect() { return this.sortBy === 'cliente'; },
        showDatePicker() { return ['fecha_emision', 'created_at'].includes(this.sortBy); },
        showTextInput() { return ['nro_ingreso', 'mic_referencia'].includes(this.sortBy); },
        showEstadoSelect() { return this.sortBy === 'estado_factura'; },
        get filteredClientes() {
            const clientes = {{ Js::from($clientes) }};
            if (!this.clienteSearch) return clientes;
            return clientes.filter(c => c.nombre_cliente.toLowerCase().includes(this.clienteSearch.toLowerCase()));
        },
        selectCliente(id, nombre) { this.searchTerm = id; this.clienteSearch = nombre; this.showClienteDropdown = false; },
        clearFilter() { window.location.href = '{{ route('facturas.index') }}'; },
        submitFilter(e) {
            if (this.showClienteSelect() && !this.searchTerm) { e.preventDefault(); alert('Selecciona un cliente.'); }
            else if (this.showDatePicker() && !this.searchTerm) { e.preventDefault(); alert('Selecciona una fecha.'); }
        },
        generatePDF() {
            if (this.selectedFacturas.length === 0) { alert('Selecciona al menos una factura'); return; }
            const form = document.createElement('form');
            form.method = 'POST'; form.action = '{{ route('facturas.pdf-multiple') }}'; form.target = '_blank';
            const csrf = document.createElement('input'); csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = '{{ csrf_token() }}'; form.appendChild(csrf);
            const ids = document.createElement('input'); ids.type = 'hidden'; ids.name = 'factura_ids'; ids.value = JSON.stringify(this.selectedFacturas); form.appendChild(ids);
            document.body.appendChild(form); form.submit(); document.body.removeChild(form);
        },
        async bulkEstado(estado) {
            if (this.selectedFacturas.length === 0) { alert('Selecciona al menos una factura'); return; }
            if (!confirm(`¿Marcar ${this.selectedFacturas.length} factura(s) como ${estado}?`)) return;
            const resp = await fetch('{{ route('facturas.bulk-estado') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: JSON.stringify({ factura_ids: JSON.stringify(this.selectedFacturas), estado_factura: estado })
            });
            const data = await resp.json();
            if (data.success) { alert(data.message); this.statusMode = false; this.selectedFacturas = []; sessionStorage.removeItem('selectedFacturas'); window.location.reload(); }
            else { alert('Error: ' + (data.message || 'Error inesperado')); }
        }
    }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8" @click.away="showClienteDropdown = false">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    <div class="flex justify-between mb-4">
                        <h3 class="text-lg">Gestión de Facturas</h3>
                        <div class="flex gap-2 flex-wrap">
                            {{-- Botón PDF Múltiple --}}
                            <button
                                @click="selectionMode = !selectionMode; statusMode = false"
                                :class="selectionMode ? 'bg-gray-500 hover:bg-gray-700' : 'bg-purple-500 hover:bg-purple-700'"
                                class="text-white font-bold py-2 px-4 rounded">
                                <span x-text="selectionMode ? 'Cancelar PDF' : 'Generar PDF Multiple'"></span>
                            </button>

                            {{-- Botón Cambio Estado Masivo --}}
                            <button
                                @click="statusMode = !statusMode; selectionMode = false"
                                :class="statusMode ? 'bg-gray-500 hover:bg-gray-700' : 'bg-amber-500 hover:bg-amber-600'"
                                class="text-white font-bold py-2 px-4 rounded">
                                <span x-text="statusMode ? 'Cancelar Estado' : 'Cambiar Estado'"></span>
                            </button>

                            <a href="{{ route('facturas.create') }}" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                Nueva Factura
                            </a>
                        </div>
                    </div>

                    {{-- Chips de selección (modo PDF) --}}
                    <div x-show="selectionMode && selectedFacturas.length > 0" x-transition class="mb-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border-2 border-blue-300 dark:border-blue-700">
                        <h4 class="font-bold text-blue-800 dark:text-blue-300 mb-2">
                            Facturas Seleccionadas para PDF (<span x-text="selectedFacturas.length"></span>)
                        </h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($facturas as $factura)
                            <div x-show="isSelected({{ $factura->id_factura }})"
                                 class="bg-white dark:bg-gray-700 px-3 py-1 rounded-full text-sm flex items-center gap-2 border border-blue-300">
                                <span class="font-medium">#{{ $factura->id_factura }}</span>
                                <span class="text-gray-600 dark:text-gray-400">{{ $factura->cliente->nombre_cliente ?? 'N/A' }}</span>
                                <button @click="toggleSelection({{ $factura->id_factura }})" class="text-red-500 hover:text-red-700 font-bold">×</button>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Chips de selección (modo Estado) --}}
                    <div x-show="statusMode && selectedFacturas.length > 0" x-transition class="mb-4 p-4 bg-amber-50 dark:bg-amber-900/20 rounded-lg border-2 border-amber-300 dark:border-amber-700">
                        <h4 class="font-bold text-amber-800 dark:text-amber-300 mb-2">
                            Facturas Seleccionadas para Cambio de Estado (<span x-text="selectedFacturas.length"></span>)
                        </h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($facturas as $factura)
                            <div x-show="isSelected({{ $factura->id_factura }})"
                                 class="bg-white dark:bg-gray-700 px-3 py-1 rounded-full text-sm flex items-center gap-2 border border-amber-300">
                                <span class="font-medium">#{{ $factura->id_factura }}</span>
                                <span class="text-gray-600 dark:text-gray-400">{{ $factura->cliente->nombre_cliente ?? 'N/A' }}</span>
                                <button @click="toggleSelection({{ $factura->id_factura }})" class="text-red-500 hover:text-red-700 font-bold">×</button>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Panel de filtros (siempre visible) --}}
                    <div class="mb-4 p-4 bg-gray-100 dark:bg-gray-700 rounded-lg">
                        <form method="GET" action="{{ route('facturas.index') }}" @submit="submitFilter">
                            <input type="hidden" name="filtered" value="1">
                            <div class="flex gap-4 items-end flex-wrap">
                                <div class="flex-1 min-w-40">
                                    <label class="block text-sm font-medium mb-1">Filtrar por</label>
                                    <select name="sort_by" x-model="sortBy" class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:border-gray-500">
                                        <option value="updated_at">Recientemente Modificadas</option>
                                        <option value="created_at">Registradas el (fecha)</option>
                                        <option value="fecha_emision">Fecha de Factura</option>
                                        <option value="cliente">Cliente</option>
                                        <option value="nro_ingreso">Nro. Ingreso</option>
                                        <option value="mic_referencia">MIC/DTA</option>
                                        <option value="estado_factura">Estado Factura</option>
                                    </select>
                                </div>

                                {{-- Orden asc/desc --}}
                                <div class="flex-1 min-w-36">
                                    <label class="block text-sm font-medium mb-1">Orden</label>
                                    <select name="sort_order" x-model="sortOrder" class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:border-gray-500">
                                        <option value="desc">Descendente</option>
                                        <option value="asc">Ascendente</option>
                                    </select>
                                </div>

                                {{-- Selector de cliente --}}
                                <div class="flex-1 min-w-48 relative" x-show="showClienteSelect()">
                                    <label class="block text-sm font-medium mb-1">Seleccionar Cliente</label>
                                    <div class="relative">
                                        <button type="button" @click="showClienteDropdown = !showClienteDropdown"
                                                class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:text-white px-3 py-2 text-left border flex justify-between items-center">
                                            <span x-text="clienteSearch || 'Seleccionar cliente...'"></span>
                                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                            </svg>
                                        </button>
                                        <div x-show="showClienteDropdown" x-transition class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-600 border border-gray-300 rounded-md shadow-lg max-h-80 overflow-hidden">
                                            <div class="p-2 border-b border-gray-200 dark:border-gray-500 sticky top-0 bg-white dark:bg-gray-600">
                                                <input type="text" x-model="clienteSearch" placeholder="Buscar cliente..." class="w-full rounded-md border-gray-300 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm" @click.stop>
                                            </div>
                                            <div class="overflow-y-auto max-h-64">
                                                <template x-for="cliente in filteredClientes" :key="cliente.id_cliente">
                                                    <button type="button" @click="selectCliente(cliente.id_cliente, cliente.nombre_cliente)"
                                                            class="w-full text-left px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-700 text-sm" x-text="cliente.nombre_cliente">
                                                    </button>
                                                </template>
                                                <div x-show="filteredClientes.length === 0" class="px-4 py-2 text-sm text-gray-500">No se encontraron clientes</div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="search_term" x-model="searchTerm" :disabled="!showClienteSelect()">
                                    </div>
                                </div>

                                {{-- Input de fecha --}}
                                <div class="flex-1 min-w-40" x-show="showDatePicker()">
                                    <label class="block text-sm font-medium mb-1">Seleccionar Fecha</label>
                                    <input type="date" name="search_term" x-model="searchTerm" :disabled="!showDatePicker()"
                                           class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:border-gray-500 dark:text-white">
                                </div>

                                {{-- Input de texto (nro_ingreso, mic) --}}
                                <div class="flex-1 min-w-40" x-show="showTextInput()">
                                    <label class="block text-sm font-medium mb-1">Buscar texto</label>
                                    <input type="text" name="search_term" x-model="searchTerm" :disabled="!showTextInput()"
                                           placeholder="Ingresa el valor..."
                                           class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:border-gray-500 dark:text-white px-3 py-2">
                                </div>

                                {{-- Select Estado Factura --}}
                                <div class="flex-1 min-w-40" x-show="showEstadoSelect()">
                                    <label class="block text-sm font-medium mb-1">Estado</label>
                                    <select name="search_term" x-model="searchTerm" :disabled="!showEstadoSelect()"
                                            class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:border-gray-500 dark:text-white">
                                        <option value="">-- Todos --</option>
                                        <option value="PENDIENTE">PENDIENTE</option>
                                        <option value="PAGADO">PAGADO</option>
                                        <option value="ADEUDADO">ADEUDADO</option>
                                        <option value="CANCELADO">CANCELADO</option>
                                    </select>
                                </div>

                                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded whitespace-nowrap">
                                    Aplicar Filtro
                                </button>
                                <button type="button" @click="clearFilter()" x-show="filterActive"
                                        class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded whitespace-nowrap">
                                    Quitar Filtro
                                </button>
                            </div>

                            <div class="mt-3 flex justify-between items-center text-sm">
                                <span class="text-gray-600 dark:text-gray-400">
                                    <span x-text="selectedFacturas.length"></span> factura(s) seleccionada(s)
                                </span>
                                @if(request()->has('sort_by') && request('sort_by') !== 'updated_at' && request()->filled('search_term'))
                                <span class="text-blue-600 dark:text-blue-400 font-medium">
                                    Filtro activo:
                                    @if(request('sort_by') === 'cliente')
                                        Cliente: {{ $clientes->where('id_cliente', request('search_term'))->first()->nombre_cliente ?? 'Desconocido' }}
                                    @elseif(request('sort_by') === 'fecha_emision')
                                        Fecha de Factura: {{ request('search_term') }}
                                    @elseif(request('sort_by') === 'created_at')
                                        Creadas el: {{ request('search_term') }}
                                    @elseif(request('sort_by') === 'nro_ingreso')
                                        Nro. Ingreso: {{ request('search_term') }}
                                    @elseif(request('sort_by') === 'mic_referencia')
                                        MIC/DTA: {{ request('search_term') }}
                                    @elseif(request('sort_by') === 'estado_factura')
                                        Estado: {{ request('search_term') }}
                                    @endif
                                </span>
                                @endif
                            </div>
                        </form>
                    </div>

                    @if ($message = Session::get('success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">{{ $message }}</div>
                    @endif
                    @if ($message = Session::get('error'))
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">{{ $message }}</div>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-sm">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th x-show="selectionMode || statusMode" class="py-2 px-3 border-b text-center w-12">
                                        <input type="checkbox"
                                            @change="$event.target.checked ? selectedFacturas = {{ $facturas->pluck('id_factura')->toJson() }} : selectedFacturas = []"
                                            class="rounded">
                                    </th>
                                    <th class="py-2 px-3 border-b text-left">ID</th>
                                    <th class="py-2 px-3 border-b text-left">Cliente</th>
                                    <th class="py-2 px-3 border-b text-left">Nro. Ingreso</th>
                                    <th class="py-2 px-3 border-b text-left">MIC/DTA</th>
                                    <th class="py-2 px-3 border-b text-left">Fecha</th>
                                    <th class="py-2 px-3 border-b text-right">Total Calc.</th>
                                    <th class="py-2 px-3 border-b text-center">Estado</th>
                                    <th x-show="!selectionMode && !statusMode" class="py-2 px-3 border-b text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($facturas as $factura)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-750">
                                        <td x-show="selectionMode || statusMode" class="py-2 px-3 border-b text-center">
                                            <input type="checkbox"
                                                :checked="isSelected({{ $factura->id_factura }})"
                                                @change="toggleSelection({{ $factura->id_factura }})"
                                                class="rounded">
                                        </td>
                                        <td class="py-2 px-3 border-b">{{ $factura->id_factura }}</td>
                                        <td class="py-2 px-3 border-b">{{ $factura->cliente->nombre_cliente ?? 'N/A' }}</td>
                                        <td class="py-2 px-3 border-b text-gray-600 dark:text-gray-400">{{ $factura->nro_ingreso ?? '—' }}</td>
                                        <td class="py-2 px-3 border-b text-gray-600 dark:text-gray-400">{{ $factura->mic_referencia ?? '—' }}</td>
                                        <td class="py-2 px-3 border-b">{{ $factura->fecha_emision }}</td>
                                        <td class="py-2 px-3 border-b text-right">{{ number_format($factura->monto_total_calculado, 2) }}</td>
                                        <td class="py-2 px-3 border-b text-center">
                                            @php
                                                $estadoBadge = match($factura->estado_factura ?? 'PENDIENTE') {
                                                    'CANCELADO' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                                                    'PAGADO'    => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
                                                    'ADEUDADO'  => 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
                                                    default     => 'bg-gray-200 text-gray-700 dark:bg-gray-600 dark:text-gray-200',
                                                };
                                            @endphp
                                            <span class="px-2 py-1 rounded-full text-xs font-bold {{ $estadoBadge }}">
                                                {{ $factura->estado_factura ?? 'PENDIENTE' }}
                                            </span>
                                        </td>
                                        <td x-show="!selectionMode && !statusMode" class="py-2 px-3 border-b text-center space-x-2">
                                            <a href="{{ route('facturas.edit', $factura->id_factura) }}" class="text-blue-600 hover:underline">Editar</a>
                                            <a href="{{ route('facturas.show', $factura->id_factura) }}" class="text-gray-600 hover:underline">Ver</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $facturas->links() }}
                    </div>

                </div>
            </div>
        </div>

        {{-- Botón flotante PDF --}}
        <div x-show="selectionMode && selectedFacturas.length > 0" x-transition class="fixed bottom-8 right-8 z-50">
            <button @click="generatePDF()"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 px-6 rounded-full shadow-lg flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Generar PDF (<span x-text="selectedFacturas.length"></span>)</span>
            </button>
        </div>

        {{-- Barra flotante de Cambio de Estado --}}
        <div x-show="statusMode && selectedFacturas.length > 0" x-transition
             class="fixed bottom-8 left-1/2 -translate-x-1/2 z-50 bg-white dark:bg-gray-800 shadow-2xl rounded-2xl px-6 py-4 flex items-center gap-4 border border-gray-200 dark:border-gray-700">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                <span x-text="selectedFacturas.length"></span> factura(s) seleccionada(s) — Marcar como:
            </span>
            <button @click="bulkEstado('CANCELADO')"
                    class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-5 rounded-full text-sm">
                ✓ CANCELADO
            </button>
            <button @click="bulkEstado('PENDIENTE')"
                    class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-5 rounded-full text-sm">
                ⏳ PENDIENTE
            </button>
        </div>

    </div>
</x-app-layout>
