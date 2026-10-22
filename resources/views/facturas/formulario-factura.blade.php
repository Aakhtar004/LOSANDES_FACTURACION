@props(['factura' => null, 'clientes'])

@php
$facturaData = [
    'costo_ing_balanza'    => old('costo_ing_balanza', $factura->costo_ing_balanza ?? 0),
    'costo_ing_zofra'      => old('costo_ing_zofra', $factura->costo_ing_zofra ?? 0),
    'costo_ing_formato'    => old('costo_ing_formato', $factura->costo_ing_formato ?? 0),
    'costo_ing_descarga'   => old('costo_ing_descarga', $factura->costo_ing_descarga ?? 0),
    'costo_ing_hora_extra' => old('costo_ing_hora_extra', $factura->costo_ing_hora_extra ?? 0),
    'costo_ing_tramite'    => old('costo_ing_tramite', $factura->costo_ing_tramite ?? 0),
    'costo_ing_tarja'      => old('costo_ing_tarja', $factura->costo_ing_tarja ?? 0),
    'almacenaje_modo_compartido' => old('almacenaje_modo_compartido', $factura->almacenaje_modo_compartido ?? 0),
];

// Obtener almacenajes existentes si es edición
$almacenajesExistentes = [];
$fechaInicioAlmacenaje = '';
$fechaFinAlmacenaje    = '';
$monedaAlmacenaje      = 'PEN';
$tipoCambioAlmacenaje  = 1.0000;
if ($factura && $factura->exists && $factura->almacenajes->count() > 0) {
    $almacenajesExistentes = $factura->almacenajes->map(function($alm) {
        return [
            'fecha_inicio'   => $alm->fecha_inicio->format('Y-m-d'),
            'fecha_fin'      => $alm->fecha_fin->format('Y-m-d'),
            'monto_original' => $alm->monto_original,
            'monto_base'     => $alm->monto_base,
            'incluir'        => true
        ];
    })->toArray();
    $fechaInicioAlmacenaje = $factura->almacenajes->min('fecha_inicio')->format('Y-m-d');
    $fechaFinAlmacenaje    = $factura->almacenajes->max('fecha_fin')->format('Y-m-d');
    $monedaAlmacenaje      = $factura->almacenajes->first()->moneda ?? 'PEN';
    $tipoCambioAlmacenaje  = $factura->almacenajes->first()->tipo_cambio ?? 1.0000;
}

// Salidas existentes (nueva tabla) o legacy desde tb_facturas
$salidasExistentes = [];
if ($factura && $factura->exists) {
    if ($factura->salidas->count() > 0) {
        // Salidas desde la nueva tabla
        $salidasExistentes = $factura->salidas->map(function($s) {
            return [
                'nro_salida'           => $s->nro_salida,
                'costo_sal_balanza'    => (float) $s->costo_sal_balanza,
                'costo_sal_zofra'      => (float) $s->costo_sal_zofra,
                'costo_sal_formato'    => (float) $s->costo_sal_formato,
                'costo_sal_carga'      => (float) $s->costo_sal_carga,
                'costo_sal_hora_extra' => (float) $s->costo_sal_hora_extra,
                'costo_sal_tramite'    => (float) $s->costo_sal_tramite,
            ];
        })->toArray();
    } else {
        // Fallback legacy: pre-poblar primera salida con campos de tb_facturas
        $legacyTotal = ($factura->costo_sal_balanza ?? 0)
                     + ($factura->costo_sal_zofra ?? 0)
                     + ($factura->costo_sal_formato ?? 0)
                     + ($factura->costo_sal_carga ?? 0)
                     + ($factura->costo_sal_hora_extra ?? 0)
                     + ($factura->costo_sal_tramite ?? 0);
        if ($legacyTotal > 0) {
            $salidasExistentes[] = [
                'costo_sal_balanza'    => (float) ($factura->costo_sal_balanza ?? 0),
                'costo_sal_zofra'      => (float) ($factura->costo_sal_zofra ?? 0),
                'costo_sal_formato'    => (float) ($factura->costo_sal_formato ?? 0),
                'costo_sal_carga'      => (float) ($factura->costo_sal_carga ?? 0),
                'costo_sal_hora_extra' => (float) ($factura->costo_sal_hora_extra ?? 0),
                'costo_sal_tramite'    => (float) ($factura->costo_sal_tramite ?? 0),
            ];
        }
    }
}
// Pagos existentes
$pagosExistentes = [];
if ($factura && $factura->exists && isset($factura->pagos)) {
    $pagosExistentes = $factura->pagos->map(function($p) {
        return [
            'monto'       => (float) $p->monto,
            'fecha'       => $p->fecha->format('Y-m-d'),
            'moneda'      => $p->moneda,
            'tipo_cambio' => (float) $p->tipo_cambio,
            'notas'       => $p->notas ?? '',
        ];
    })->toArray();
}

$estadoActual = old('estado_factura', $factura->estado_factura ?? 'PENDIENTE');
@endphp

<div x-data="facturaCalculator({{ json_encode($facturaData) }}, {{ json_encode($almacenajesExistentes) }}, '{{ $fechaInicioAlmacenaje }}', '{{ $fechaFinAlmacenaje }}', '{{ $monedaAlmacenaje }}', {{ $tipoCambioAlmacenaje }}, {{ json_encode($salidasExistentes) }}, {{ json_encode($pagosExistentes) }}, '{{ $estadoActual }}')" x-init="init()">  
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        
        <!-- Sección 1: Datos Generales -->
        <div class="col-span-1 md:col-span-2 bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
            <h3 class="font-bold text-lg mb-4 text-gray-800 dark:text-white">Datos Generales</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="relative z-50">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cliente *</label>
                    
                    @php
                        $clientesArray = $clientes->map(function($c) {
                            return ['id' => $c->id_cliente, 'nombre' => $c->nombre_cliente];
                        })->values()->toJson();
                        $oldCliente = old('id_cliente', $factura->id_cliente ?? '');
                    @endphp

                    <div x-data="{
                            open: false,
                            search: '',
                            selected: '{{ $oldCliente }}',
                            options: {{ $clientesArray }},
                            
                            get filteredOptions() {
                                if (this.search === '') return this.options;
                                return this.options.filter(i => i.nombre.toLowerCase().includes(this.search.toLowerCase()));
                            },
                            
                            get selectedName() {
                                let option = this.options.find(i => i.id == this.selected);
                                return option ? option.nombre : '-- Seleccionar --';
                            }
                        }" 
                        @click.away="open = false; search = ''" 
                        class="relative mt-1">

                        <input type="hidden" name="id_cliente" x-model="selected" required>
                        
                        <!-- Select button -->
                        <button type="button" 
                                @click="open = !open; if(open) { $nextTick(() => $refs.searchInput.focus()) }" 
                                class="w-full bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm pl-3 pr-10 py-2 text-left focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            <span x-text="selectedName" class="block truncate" :class="{'text-gray-400 dark:text-gray-400': !selected, 'text-gray-700 dark:text-gray-200': selected}"></span>
                            <span class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 3a1 1 0 01.707.293l3 3a1 1 0 01-1.414 1.414L10 5.414 7.707 7.707a1 1 0 01-1.414-1.414l3-3A1 1 0 0110 3zm-3.707 9.293a1 1 0 011.414 0L10 14.586l2.293-2.293a1 1 0 011.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </button>

                        <!-- Dropdown menu -->
                        <div x-show="open" 
                             x-transition
                             class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 focus:outline-none sm:text-sm"
                             style="display: none; top: 100%;">
                            
                            <!-- Search input container -->
                            <div class="px-2 pb-2 pt-1 sticky top-0 bg-white dark:bg-gray-800 z-20 border-b border-gray-200 dark:border-gray-700">
                                <input x-ref="searchInput" 
                                       x-model="search" 
                                       type="text" 
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm p-2 outline-none" 
                                       placeholder="Buscar cliente..." />
                            </div>

                            <!-- Options list -->
                            <ul class="max-h-48 overflow-y-auto w-full">
                                <li class="cursor-pointer select-none relative py-2 pl-3 pr-9 hover:bg-gray-100 dark:hover:bg-gray-700" 
                                    @click="selected = ''; open = false; search = ''">
                                    <span class="block truncate font-normal text-gray-500 dark:text-gray-400">-- Seleccionar --</span>
                                </li>
                                
                                <template x-for="option in filteredOptions" :key="option.id">
                                    <li class="cursor-pointer select-none relative py-2 pl-3 pr-9 border-t border-gray-100 dark:border-gray-700"
                                        :class="{'bg-blue-600 text-white': selected == option.id, 'text-gray-900 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700': selected != option.id}"
                                        @click="selected = option.id; open = false; search = ''">
                                        <span x-text="option.nombre" class="block truncate" :class="{'font-semibold': selected == option.id, 'font-normal': selected != option.id}"></span>
                                        
                                        <span x-show="selected == option.id" class="absolute inset-y-0 right-0 flex items-center pr-4" :class="{'text-white': selected == option.id, 'text-blue-600': selected != option.id}">
                                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                            </svg>
                                        </span>
                                    </li>
                                </template>
                                
                                <li x-show="filteredOptions.length === 0" class="cursor-default select-none relative py-2 pl-3 pr-9 text-gray-500 dark:text-gray-400 text-center">
                                    No se encontraron resultados
                                </li>
                            </ul>
                        </div>
                    </div>
                    @error('id_cliente') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fecha Emisión *</label>
                    <input type="date" name="fecha_emision" value="{{ old('fecha_emision', $factura->fecha_emision ?? date('Y-m-d')) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white" required>
                    @error('fecha_emision') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nro Ingreso</label>
                    <input type="text" name="nro_ingreso" value="{{ old('nro_ingreso', $factura->nro_ingreso ?? '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">MIC Referencia</label>
                    <input type="text" name="mic_referencia" value="{{ old('mic_referencia', $factura->mic_referencia ?? '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cant. Bultos</label>
                    <input type="number" name="cant_bulto" min="0" value="{{ old('cant_bulto', $factura->cant_bulto ?? '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white" placeholder="0">
                    @error('cant_bulto') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Estado Factura *</label>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 mb-1">
                        ℹ️ Auto: Sin pagos=<strong>PENDIENTE</strong> · Con pago=<strong>PAGADO</strong> · Con salida+saldo&gt;0=<strong>ADEUDADO</strong> · Con salida+saldo=0=<strong>CANCELADO</strong>
                    </p>
                    <select name="estado_factura" x-model="estadoFactura"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white" required>
                        <option value="">-- Calcular automáticamente --</option>
                        <option value="PENDIENTE">PENDIENTE</option>
                        <option value="PAGADO">PAGADO</option>
                        <option value="ADEUDADO">ADEUDADO</option>
                        <option value="CANCELADO">CANCELADO</option>
                    </select>
                    <!-- Badge de estado sugerido en tiempo real -->
                    <div class="mt-1.5 flex items-center gap-2 text-xs">
                        <span class="text-gray-500 dark:text-gray-400">Sugerido:</span>
                        <span class="px-2 py-0.5 rounded-full font-bold"
                              :class="{
                                  'bg-gray-200 text-gray-700 dark:bg-gray-600 dark:text-gray-200': estadoSugerido === 'PENDIENTE',
                                  'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200': estadoSugerido === 'PAGADO',
                                  'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200': estadoSugerido === 'ADEUDADO',
                                  'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200': estadoSugerido === 'CANCELADO',
                              }"
                              x-text="estadoSugerido">
                        </span>
                        <button type="button" @click="estadoFactura = estadoSugerido"
                                class="text-blue-600 dark:text-blue-400 underline hover:no-underline">
                            Usar este
                        </button>
                    </div>
                    @error('estado_factura') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- Sección 2: Costos de Ingreso -->
        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
            <h3 class="font-bold text-lg mb-4 text-blue-800 dark:text-blue-300">Costos de Ingreso</h3>
            <div class="grid grid-cols-1 gap-3">
                @foreach([
                    'costo_ing_balanza' => 'Balanza',
                    'costo_ing_zofra' => 'Zofra',
                    'costo_ing_formato' => 'Formato',
                    'costo_ing_descarga' => 'Descarga',
                    'costo_ing_hora_extra' => 'Hora Extra',
                    'costo_ing_tramite' => 'Trámite',
                    'costo_ing_tarja' => 'Tarja'
                ] as $field => $label)
                <div class="flex items-center justify-between">
                    <label class="text-sm w-1/3 dark:text-gray-300">{{ $label }}</label>
                    <input type="number" step="0.01" min="0" max="99999999.99" name="{{ $field }}" x-model.number="{{ $field }}" class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white text-right">
                </div>
                @endforeach
            </div>
        </div>

        <!-- Sección 3: Costos de Salida (múltiple) -->
        <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-lg text-green-800 dark:text-green-300">Costos de Salida</h3>
                <button type="button" @click="agregarSalida()"
                        class="flex items-center gap-1 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold px-3 py-1.5 rounded transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Agregar Salida
                </button>
            </div>

            <!-- Sin salidas -->
            <div x-show="salidas.length === 0" class="text-center py-6 text-gray-400 dark:text-gray-500 text-sm border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg">
                Sin salidas registradas. Haz clic en &ldquo;Agregar Salida&rdquo; para a&ntilde;adir una.
            </div>

            <!-- Tabs de navegación -->
            <div x-show="salidas.length > 0">
                <!-- Tabs numerados -->
                <div class="flex flex-wrap gap-1 mb-3">
                    <template x-for="(s, i) in salidas" :key="'tab-' + i">
                        <button type="button"
                                @click="salidaActiva = i"
                                :class="salidaActiva === i
                                    ? 'bg-green-600 text-white'
                                    : 'bg-white dark:bg-gray-700 text-green-700 dark:text-green-300 border border-green-400'"
                                class="px-3 py-1 rounded text-sm font-semibold transition-colors">
                            <span x-text="s.nro_salida ? 'Salida ' + s.nro_salida : 'Salida ' + (i + 1)"></span>
                        </button>
                    </template>
                </div>

                <!-- Panel activo — un div por salida, sin nested x-for -->
                <template x-for="(s, i) in salidas" :key="'panel-' + i">
                    <div x-show="salidaActiva === i"
                         class="bg-white dark:bg-gray-700 p-4 rounded-lg border border-green-300 dark:border-green-700">

                        <!-- Header -->
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-semibold text-green-800 dark:text-green-300 text-sm"
                                  x-text="s.nro_salida ? 'Salida Nro. ' + s.nro_salida : 'Salida ' + (i + 1)"></span>
                            <button type="button" @click="eliminarSalida(i)"
                                    class="text-red-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded p-1 transition-colors"
                                    title="Eliminar esta salida">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>

                        <!-- Nro. de Salida (usuario lo ingresa) -->
                        <div class="flex items-center justify-between mb-3 pb-3 border-b border-green-200 dark:border-green-600">
                            <label class="text-sm font-semibold w-1/3 text-green-800 dark:text-green-300">Nro. Salida</label>
                            <input type="text"
                                   :name="'salidas[' + i + '][nro_salida]'"
                                   x-model="s.nro_salida"
                                   placeholder="Ej: 001, 2349/26"
                                   class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right font-semibold">
                        </div>

                        <!-- Campos de costos (sin x-for anidado para mantener reactividad) -->
                        <div class="grid grid-cols-1 gap-2">
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300">Balanza</label>
                                <input type="number" step="0.01" min="0" max="99999999.99"
                                       :name="'salidas[' + i + '][costo_sal_balanza]'"
                                       x-model.number="s.costo_sal_balanza"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right"
                                       placeholder="0.00">
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300">Zofra</label>
                                <input type="number" step="0.01" min="0" max="99999999.99"
                                       :name="'salidas[' + i + '][costo_sal_zofra]'"
                                       x-model.number="s.costo_sal_zofra"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right"
                                       placeholder="0.00">
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300">Formato</label>
                                <input type="number" step="0.01" min="0" max="99999999.99"
                                       :name="'salidas[' + i + '][costo_sal_formato]'"
                                       x-model.number="s.costo_sal_formato"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right"
                                       placeholder="0.00">
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300">Carga</label>
                                <input type="number" step="0.01" min="0" max="99999999.99"
                                       :name="'salidas[' + i + '][costo_sal_carga]'"
                                       x-model.number="s.costo_sal_carga"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right"
                                       placeholder="0.00">
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300">Hora Extra</label>
                                <input type="number" step="0.01" min="0" max="99999999.99"
                                       :name="'salidas[' + i + '][costo_sal_hora_extra]'"
                                       x-model.number="s.costo_sal_hora_extra"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right"
                                       placeholder="0.00">
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300">Trámite</label>
                                <input type="number" step="0.01" min="0" max="99999999.99"
                                       :name="'salidas[' + i + '][costo_sal_tramite]'"
                                       x-model.number="s.costo_sal_tramite"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right"
                                       placeholder="0.00">
                            </div>
                        </div>

                        <!-- Subtotal (acceso directo a s.* — reactivo) -->
                        <div class="mt-3 pt-2 border-t border-green-200 dark:border-green-700 flex justify-between items-center">
                            <span class="text-sm font-semibold text-green-700 dark:text-green-300"
                                  x-text="'Subtotal' + (s.nro_salida ? ' Salida ' + s.nro_salida : ' Salida ' + (i + 1)) + ':'"></span>
                            <span class="font-bold text-green-700 dark:text-green-300"
                                  x-text="'S/ ' + (
                                      (parseFloat(s.costo_sal_balanza)    || 0) +
                                      (parseFloat(s.costo_sal_zofra)      || 0) +
                                      (parseFloat(s.costo_sal_formato)    || 0) +
                                      (parseFloat(s.costo_sal_carga)      || 0) +
                                      (parseFloat(s.costo_sal_hora_extra) || 0) +
                                      (parseFloat(s.costo_sal_tramite)    || 0)
                                  ).toFixed(2)"></span>
                        </div>

                    </div>
                </template>

                <!-- Total de todas las salidas -->
                <div class="mt-3 p-3 bg-green-100 dark:bg-green-900/40 rounded flex justify-between items-center">
                    <span class="font-semibold text-green-800 dark:text-green-200">Total Costos de Salida:</span>
                    <span class="text-xl font-bold text-green-700 dark:text-green-300"
                          x-text="'S/ ' + totalSalidas.toFixed(2)"></span>
                </div>
            </div>
        </div>
        <!-- Sección 3b: Pagos Adelantados -->
        <div class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg">
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h3 class="font-bold text-lg text-purple-800 dark:text-purple-300">Pagos Adelantados</h3>
                    <p class="text-xs text-purple-600 dark:text-purple-400 mt-0.5">
                        ℹ️ Registra los pagos recibidos del cliente. El saldo se calcula automáticamente.
                    </p>
                </div>
                <button type="button" @click="agregarPago()"
                        class="flex items-center gap-1 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold px-3 py-1.5 rounded transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Agregar Pago
                </button>
            </div>

            <!-- Sin pagos -->
            <div x-show="pagos.length === 0" class="text-center py-4 text-gray-400 dark:text-gray-500 text-sm border-2 border-dashed border-purple-300 dark:border-purple-700 rounded-lg">
                Sin pagos registrados. Haz clic en &ldquo;Agregar Pago&rdquo; para añadir uno.
            </div>

            <!-- Tabs + Paneles -->
            <div x-show="pagos.length > 0">
                <!-- Tabs -->
                <div class="flex flex-wrap gap-1 mb-3">
                    <template x-for="(p, i) in pagos" :key="'ptab-' + i">
                        <button type="button" @click="pagoActivo = i"
                                :class="pagoActivo === i ? 'bg-purple-600 text-white' : 'bg-white dark:bg-gray-700 text-purple-700 dark:text-purple-300 border border-purple-400'"
                                class="px-3 py-1 rounded text-sm font-semibold transition-colors">
                            <span x-text="'Pago ' + (i + 1)"></span>
                        </button>
                    </template>
                </div>

                <!-- Panel por pago (sin x-for anidado) -->
                <template x-for="(p, i) in pagos" :key="'ppanel-' + i">
                    <div x-show="pagoActivo === i"
                         class="bg-white dark:bg-gray-700 p-4 rounded-lg border border-purple-300 dark:border-purple-700">
                        <!-- Header -->
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-semibold text-purple-800 dark:text-purple-300 text-sm" x-text="'Pago ' + (i + 1)"></span>
                            <button type="button" @click="eliminarPago(i)"
                                    class="text-red-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded p-1 transition-colors" title="Eliminar">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                        <!-- Campos -->
                        <div class="grid grid-cols-1 gap-2">
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300 font-semibold">Monto</label>
                                <input type="number" step="0.01" min="0.01" :name="'pagos[' + i + '][monto]'"
                                       x-model.number="p.monto"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right" placeholder="0.00">
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300 font-semibold">Fecha</label>
                                <input type="date" :name="'pagos[' + i + '][fecha]'"
                                       x-model="p.fecha"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white">
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300 font-semibold">Moneda</label>
                                <select :name="'pagos[' + i + '][moneda]'" x-model="p.moneda"
                                        class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white">
                                    <option value="PEN">Soles (PEN)</option>
                                    <option value="USD">Dólares (USD)</option>
                                </select>
                            </div>
                            <div class="flex items-center justify-between" x-show="p.moneda === 'USD'">
                                <label class="text-sm w-1/3 dark:text-gray-300 font-semibold">Tipo Cambio</label>
                                <input type="number" step="0.0001" min="0.0001" :name="'pagos[' + i + '][tipo_cambio]'"
                                       x-model.number="p.tipo_cambio"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right" placeholder="3.7500">
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm w-1/3 dark:text-gray-300">Notas</label>
                                <input type="text" :name="'pagos[' + i + '][notas]'" x-model="p.notas"
                                       class="w-2/3 rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white" placeholder="Referencia, banco...">
                            </div>
                        </div>
                        <!-- Equivalente en PEN -->
                        <div class="mt-3 pt-2 border-t border-purple-200 dark:border-purple-700 flex justify-between items-center">
                            <span class="text-sm font-semibold text-purple-700 dark:text-purple-300">Equivalente en PEN:</span>
                            <span class="font-bold text-purple-700 dark:text-purple-300"
                                  x-text="'S/ ' + (p.moneda === 'USD' ? (p.monto * (p.tipo_cambio || 1)) : p.monto).toFixed(2)"></span>
                        </div>
                    </div>
                </template>

                <!-- Total pagado y saldo -->
                <div class="mt-3 p-3 bg-purple-100 dark:bg-purple-900/40 rounded space-y-1">
                    <div class="flex justify-between items-center">
                        <span class="font-semibold text-purple-800 dark:text-purple-200">Total Pagado (PEN):</span>
                        <span class="text-lg font-bold text-purple-700 dark:text-purple-300" x-text="'S/ ' + totalPagosPen.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="font-semibold" :class="saldoPendiente <= 0 ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-300'">Saldo Pendiente:</span>
                        <span class="text-lg font-bold" :class="saldoPendiente <= 0 ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-400'"
                              x-text="'S/ ' + Math.max(0, saldoPendiente).toFixed(2)"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sección 3c: Notas -->
        <div class="col-span-1 md:col-span-2 bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg">
            <h3 class="font-bold text-lg mb-4 text-amber-800 dark:text-amber-300">Notas</h3>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Observaciones / Notas adicionales</label>
                <textarea name="nota" 
                          rows="3"
                          placeholder="Ingresa cualquier nota o observación sobre esta factura..."
                          class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white resize-none">{{ old('nota', $factura->nota ?? '') }}</textarea>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Máximo 1000 caracteres</p>
            </div>
        </div>

        <!-- Sección 4: Almacenaje por Períodos de 30 Días -->
        <div class="col-span-1 md:col-span-2 bg-yellow-50 dark:bg-yellow-900/20 p-4 rounded-lg">
            <h3 class="font-bold text-lg mb-4 text-yellow-800 dark:text-yellow-300">Almacenaje por Períodos de 30 Días</h3>
            
            <!-- Configuración: Fechas, Moneda y Tipo Cambio -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fecha Inicio</label>
                    <input type="date" x-model="almacenaje.fechaInicio" @change="generarPeriodos()" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fecha Fin</label>
                    <input type="date" x-model="almacenaje.fechaFin" @change="generarPeriodos()"
                           :min="minFechaFinSegura"
                           class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <p x-show="minFechaFinSegura !== ''" class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                        ⚠️ Fecha mínima: <span x-text="minFechaFinSegura"></span> (hay períodos con monto registrado)
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Moneda</label>
                    <select x-model="almacenaje.moneda" @change="calcularTotalAlmacenaje()" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="PEN">Soles (PEN)</option>
                        <option value="USD">Dólares (USD)</option>
                    </select>
                </div>
                <div x-show="almacenaje.moneda === 'USD'">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipo Cambio</label>
                    <input type="number" step="0.0001" min="0" x-model.number="almacenaje.tipoCambio" @input="calcularTotalAlmacenaje()" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white" placeholder="3.7500">
                </div>
                <div class="md:col-span-4 flex items-start gap-3 rounded-md border border-dashed border-blue-300 bg-blue-50 p-3 dark:border-blue-700 dark:bg-blue-900/10">
                    <input type="hidden" name="almacenaje_modo_compartido" :value="almacenaje.modoCompartido ? 1 : 0">
                    <input type="checkbox" id="almacenaje_modo_compartido" x-model="almacenaje.modoCompartido" @change="generarPeriodos()" class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <label for="almacenaje_modo_compartido" class="text-sm text-gray-700 dark:text-gray-300">
                        <span class="font-semibold text-blue-700 dark:text-blue-300">Usar inicio compartido entre periodos</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">El siguiente periodo comienza en la misma fecha de cierre del anterior. Esta opción se guarda por factura y no altera el flujo legado.</span>
                    </label>
                </div>
            </div>

            <!-- Lista de períodos generados -->
            <div x-show="almacenaje.periodos.length > 0" class="mt-4">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
                    <span class="font-semibold" x-text="almacenaje.periodos.length"></span> períodos de 30 días generados:
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <template x-for="(periodo, index) in almacenaje.periodos" :key="index">
                        <div class="bg-white dark:bg-gray-700 p-3 rounded border border-gray-300 dark:border-gray-600">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-sm font-medium dark:text-gray-300" x-text="periodo.label"></label>
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center" x-show="index === almacenaje.periodos.length - 1 && periodo.parcial">
                                        <input type="checkbox" :id="'incluir_' + index" x-model="periodo.incluir" @change="calcularTotalAlmacenaje()" class="rounded border-gray-300 text-yellow-600 mr-2">
                                        <label :for="'incluir_' + index" class="text-xs text-gray-600 dark:text-gray-400">Incluir</label>
                                    </div>
                                    {{-- Botón eliminar período --}}
                                    <button type="button"
                                            @click="deletePeriodo(index)"
                                            class="text-red-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded p-1 transition-colors"
                                            title="Eliminar este período">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 mb-2" x-text="periodo.inicio + ' → ' + periodo.fin + ' (' + periodo.dias + ' días)'"></div>
                            <input type="number" step="0.01" min="0" max="99999999.99" 
                                   :disabled="index === almacenaje.periodos.length - 1 && periodo.parcial && !periodo.incluir"
                                   x-model.number="periodo.monto"
                                   @input="calcularTotalAlmacenaje()"
                                   class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-600 dark:text-white text-right"
                                   placeholder="0.00">
                            <!-- Campos hidden -->
                            <input type="hidden" :name="'almacenajes[' + index + '][fecha_inicio]'" :value="periodo.inicio">
                            <input type="hidden" :name="'almacenajes[' + index + '][fecha_fin]'" :value="periodo.fin">
                            <input type="hidden" :name="'almacenajes[' + index + '][moneda]'" :value="almacenaje.moneda">
                            <input type="hidden" :name="'almacenajes[' + index + '][tipo_cambio]'" :value="almacenaje.tipoCambio">
                            <input type="hidden" :name="'almacenajes[' + index + '][monto_original]'" :value="periodo.incluir ? periodo.monto : 0">
                            <input type="hidden" :name="'almacenajes[' + index + '][monto_base]'" :value="periodo.incluir ? (almacenaje.moneda === 'USD' ? periodo.monto * almacenaje.tipoCambio : periodo.monto) : 0">
                        </div>
                    </template>
                </div>
                
                <!-- Resumen Totales -->
                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="p-3 bg-yellow-100 dark:bg-yellow-900/40 rounded">
                        <div class="text-sm font-semibold dark:text-white mb-1">Total Original (<span x-text="almacenaje.moneda"></span>):</div>
                        <div class="text-xl font-bold text-yellow-700 dark:text-yellow-400" x-text="almacenaje.totalOriginal.toFixed(2)"></div>
                    </div>
                    <div class="p-3 bg-blue-100 dark:bg-blue-900/40 rounded">
                        <div class="text-sm font-semibold dark:text-white mb-1">Total Base (PEN):</div>
                        <div class="text-xl font-bold text-blue-700 dark:text-blue-400" x-text="almacenaje.totalBase.toFixed(2)"></div>
                        <div x-show="almacenaje.moneda === 'USD'" class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                            Tipo cambio: <span x-text="almacenaje.tipoCambio.toFixed(4)"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Totales -->
    <div class="mt-6 p-4 bg-gray-100 dark:bg-gray-800 rounded-lg text-right">
        <p class="text-xl font-bold dark:text-white">Total Calculado:</p>
        <p class="text-3xl font-bold text-blue-600 dark:text-blue-400" x-text="'S/ ' + total.toFixed(2)"></p>
        <p class="text-xs text-gray-500 mt-1">* El cálculo final será validado por el servidor</p>
    </div>
</div>
