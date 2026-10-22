<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Detalle Factura') }} #{{ $factura->id_factura }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <div class="text-3xl font-bold">Total (PEN): S/ {{ number_format($factura->monto_total_calculado, 2) }}</div>
                            @if($factura->almacenajes && $factura->almacenajes->count() > 0 && $factura->almacenajes->first()->moneda === 'USD')
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">⚠️ Incluye conversión de Almacenaje (USD) a PEN. Ver detalle abajo.</p>
                            @endif
                        </div>
                        <div class="space-x-2">
                             <a href="{{ route('facturas.pdf', $factura->id_factura) }}" target="_blank" class="bg-gray-800 text-white px-4 py-2 rounded hover:bg-gray-900 shadow-sm flex inline-flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                PDF
                             </a>
                             <a href="{{ route('facturas.edit', $factura->id_factura) }}" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 shadow-sm">Editar</a>
                             <a href="{{ route('facturas.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600 shadow-sm">Volver</a>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded">
                            <h4 class="font-bold border-b pb-2 mb-2">Información</h4>
                            <p><strong>Cliente:</strong> {{ $factura->cliente->nombre_cliente }}</p>
                            <p><strong>RUC:</strong> {{ $factura->cliente->ruc_cliente }}</p>
                            <p><strong>Fecha:</strong> {{ $factura->fecha_emision }}</p>
                            <p><strong>Nro Ingreso:</strong> {{ $factura->nro_ingreso }}</p>
                            <p><strong>MIC:</strong> {{ $factura->mic_referencia }}</p>
                            <p><strong>Bultos:</strong> {{ $factura->cant_bulto }}</p>
                        </div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded">
                            <h4 class="font-bold border-b pb-2 mb-2">Estado</h4>
                            <!-- ANULACION MOMENTANEA DE Estado SUNAT -->
                            <!-- <p><strong>SUNAT:</strong> {{ $factura->estado_sunat }}</p> -->
                            <p><strong>Sistema:</strong> {{ $factura->estado_sistema ? 'Activo' : 'Anulado' }}</p>
                            <p class="mt-2"><strong>Cobro:</strong>
                                @php
                                    $sClass = match($factura->estado_factura ?? 'PENDIENTE') {
                                        'CANCELADO' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                                        'PAGADO'    => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
                                        'ADEUDADO'  => 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
                                        default     => 'bg-gray-200 text-gray-700 dark:bg-gray-600 dark:text-gray-200',
                                    };
                                @endphp
                                <span class="px-2 py-1 rounded-full text-xs font-bold {{ $sClass }}">
                                    {{ $factura->estado_factura ?? 'PENDIENTE' }}
                                </span>
                            </p>
                            <p class="mt-1"><strong>Creado por:</strong> {{ $factura->usuario->nombre ?? 'Sistema' }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <!-- Costos de Ingreso -->
                        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded text-sm">
                            <h4 class="font-bold border-b pb-2 mb-2 text-blue-800 dark:text-blue-300">Costos de Ingreso</h4>
                            @php
                                $subtotalIngreso =
                                    (float) ($factura->costo_ing_balanza ?? 0) +
                                    (float) ($factura->costo_ing_zofra ?? 0) +
                                    (float) ($factura->costo_ing_formato ?? 0) +
                                    (float) ($factura->costo_ing_descarga ?? 0) +
                                    (float) ($factura->costo_ing_hora_extra ?? 0) +
                                    (float) ($factura->costo_ing_tramite ?? 0) +
                                    (float) ($factura->costo_ing_tarja ?? 0);
                            @endphp
                            <ul class="space-y-1">
                                <li class="flex justify-between"><span>Balanza:</span> <span class="font-medium">{{ number_format($factura->costo_ing_balanza, 2) }}</span></li>
                                <li class="flex justify-between"><span>Zofra:</span> <span class="font-medium">{{ number_format($factura->costo_ing_zofra, 2) }}</span></li>
                                <li class="flex justify-between"><span>Formato:</span> <span class="font-medium">{{ number_format($factura->costo_ing_formato, 2) }}</span></li>
                                <li class="flex justify-between"><span>Descarga:</span> <span class="font-medium">{{ number_format($factura->costo_ing_descarga, 2) }}</span></li>
                                <li class="flex justify-between"><span>Hora Extra:</span> <span class="font-medium">{{ number_format($factura->costo_ing_hora_extra, 2) }}</span></li>
                                <li class="flex justify-between"><span>Trámite:</span> <span class="font-medium">{{ number_format($factura->costo_ing_tramite, 2) }}</span></li>
                                <li class="flex justify-between"><span>Tarja:</span> <span class="font-medium">{{ number_format($factura->costo_ing_tarja, 2) }}</span></li>
                                
                                <li class="flex justify-between border-t pt-1 mt-1">
                                    <span class="font-semibold">Subtotal:</span>
                                    <span class="font-bold">{{ number_format($subtotalIngreso, 2) }}</span>
                                </li>
                                @if($factura->almacenajes && $factura->almacenajes->count() > 0)
                                    @php
                                        $periodoIndex = 1;
                                        $monedaAlm = $factura->almacenajes->first()->moneda ?? 'PEN';
                                        $simboloMoneda = $monedaAlm === 'USD' ? '$' : 'S/';
                                    @endphp
                                    <li class="flex justify-between border-t pt-2 mt-2"><span class="font-semibold text-blue-700 dark:text-blue-400">Almacenaje ({{ $monedaAlm }}):</span></li>
                                    @foreach($factura->almacenajes as $almacenaje)
                                    <li class="flex justify-between pl-4 text-xs">
                                        <span>Período {{ $periodoIndex }} ({{ $almacenaje->fecha_inicio->format('d/m/Y') }} - {{ $almacenaje->fecha_fin->format('d/m/Y') }}):</span>
                                        <span class="font-medium">{{ $simboloMoneda }} {{ number_format($almacenaje->monto_original, 2) }}</span>
                                    </li>
                                    @php $periodoIndex++; @endphp
                                    @endforeach
                                    <li class="flex justify-between border-t pt-1 mt-1">
                                        <span class="font-semibold">Total Almacenaje ({{ $simboloMoneda }}):</span>
                                        <span class="font-bold">{{ $simboloMoneda }} {{ number_format($factura->almacenajes->sum('monto_original'), 2) }}</span>
                                    </li>
                                    @if($monedaAlm === 'USD')
                                    <li class="flex justify-between text-xs text-gray-600 dark:text-gray-400">
                                        <span>TC {{ number_format($factura->almacenajes->first()->tipo_cambio, 4) }} = S/</span>
                                        <span class="font-medium">{{ number_format($factura->costo_ing_almacenaje, 2) }}</span>
                                    </li>
                                    @endif
                                @else
                                    <li class="flex justify-between"><span>Almacenaje:</span> <span class="font-medium">{{ number_format($factura->costo_ing_almacenaje, 2) }}</span></li>
                                @endif

                            </ul>
                        </div>

                        <!-- Costos de Salida -->
                        <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded text-sm">
                            <h4 class="font-bold border-b pb-2 mb-2 text-green-800 dark:text-green-300">Costos de Salida</h4>

                            @if($factura->salidas && $factura->salidas->count() > 0)
                                {{-- Salidas desde la nueva tabla --}}
                                @foreach($factura->salidas as $sal)
                                    <div class="mb-3 {{ !$loop->last ? 'pb-3 border-b border-green-200 dark:border-green-700' : '' }}">
                                        <p class="font-semibold text-green-700 dark:text-green-300 mb-1">
                                            Salida {{ $sal->nro_salida ? 'Nro. ' . $sal->nro_salida : $loop->iteration }}
                                        </p>
                                        <ul class="space-y-1">
                                            <li class="flex justify-between"><span>Balanza:</span> <span class="font-medium">{{ number_format($sal->costo_sal_balanza, 2) }}</span></li>
                                            <li class="flex justify-between"><span>Zofra:</span> <span class="font-medium">{{ number_format($sal->costo_sal_zofra, 2) }}</span></li>
                                            <li class="flex justify-between"><span>Formato:</span> <span class="font-medium">{{ number_format($sal->costo_sal_formato, 2) }}</span></li>
                                            <li class="flex justify-between"><span>Carga:</span> <span class="font-medium">{{ number_format($sal->costo_sal_carga, 2) }}</span></li>
                                            <li class="flex justify-between"><span>Hora Extra:</span> <span class="font-medium">{{ number_format($sal->costo_sal_hora_extra, 2) }}</span></li>
                                            <li class="flex justify-between"><span>Trámite:</span> <span class="font-medium">{{ number_format($sal->costo_sal_tramite, 2) }}</span></li>
                                            <li class="flex justify-between border-t pt-1 mt-1">
                                                <span class="font-semibold">Subtotal:</span>
                                                <span class="font-bold">{{ number_format($sal->subtotal, 2) }}</span>
                                            </li>
                                        </ul>
                                    </div>
                                @endforeach
                                <div class="flex justify-between border-t-2 border-green-300 pt-2 mt-1">
                                    <span class="font-bold text-green-800 dark:text-green-200">Total Salidas:</span>
                                    <span class="font-bold text-green-700 dark:text-green-300">{{ number_format($factura->salidas->sum('subtotal'), 2) }}</span>
                                </div>
                            @else
                                {{-- Fallback: datos legacy de tb_facturas --}}
                                <ul class="space-y-1">
                                    <li class="flex justify-between"><span>Balanza Salida:</span> <span class="font-medium">{{ number_format($factura->costo_sal_balanza, 2) }}</span></li>
                                    <li class="flex justify-between"><span>Zofra Salida:</span> <span class="font-medium">{{ number_format($factura->costo_sal_zofra, 2) }}</span></li>
                                    <li class="flex justify-between"><span>Formato Salida:</span> <span class="font-medium">{{ number_format($factura->costo_sal_formato, 2) }}</span></li>
                                    <li class="flex justify-between"><span>Carga:</span> <span class="font-medium">{{ number_format($factura->costo_sal_carga, 2) }}</span></li>
                                    <li class="flex justify-between"><span>Hora Extra Salida:</span> <span class="font-medium">{{ number_format($factura->costo_sal_hora_extra, 2) }}</span></li>
                                    <li class="flex justify-between"><span>Trámite Salida:</span> <span class="font-medium">{{ number_format($factura->costo_sal_tramite, 2) }}</span></li>
                                </ul>
                            @endif
                        </div>
                    </div>
                    <!-- Pagos Adelantados -->
                    @if($factura->pagos && $factura->pagos->count() > 0)
                    <div class="col-span-1 md:col-span-2 bg-purple-50 dark:bg-purple-900/20 p-4 rounded text-sm">
                        <h4 class="font-bold border-b pb-2 mb-3 text-purple-800 dark:text-purple-300">Pagos Adelantados</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-gray-500 dark:text-gray-400 text-xs border-b">
                                        <th class="py-1 pr-3">#</th>
                                        <th class="py-1 pr-3">Fecha</th>
                                        <th class="py-1 pr-3 text-right">Monto</th>
                                        <th class="py-1 pr-3">Moneda</th>
                                        <th class="py-1 pr-3 text-right">TC</th>
                                        <th class="py-1 pr-3 text-right">Equiv. PEN</th>
                                        <th class="py-1">Notas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($factura->pagos as $pago)
                                    <tr class="border-b border-purple-100 dark:border-purple-800">
                                        <td class="py-1 pr-3 text-gray-500">{{ $loop->iteration }}</td>
                                        <td class="py-1 pr-3">{{ $pago->fecha->format('d/m/Y') }}</td>
                                        <td class="py-1 pr-3 text-right font-medium">{{ number_format($pago->monto, 2) }}</td>
                                        <td class="py-1 pr-3">{{ $pago->moneda }}</td>
                                        <td class="py-1 pr-3 text-right text-gray-500">{{ $pago->moneda === 'USD' ? number_format($pago->tipo_cambio, 4) : '—' }}</td>
                                        <td class="py-1 pr-3 text-right font-semibold text-purple-700 dark:text-purple-300">{{ number_format($pago->monto_pen, 2) }}</td>
                                        <td class="py-1 text-gray-500">{{ $pago->notas ?? '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="border-t-2 border-purple-300">
                                        <td colspan="5" class="py-2 font-bold text-purple-800 dark:text-purple-200">Total Pagado (PEN):</td>
                                        <td class="py-2 text-right font-bold text-purple-700 dark:text-purple-300">
                                            {{ number_format($factura->pagos->sum(fn($p) => $p->monto_pen), 2) }}
                                        </td>
                                        <td></td>
                                    </tr>
                                    @php
                                        $totalPagadoPen = $factura->pagos->sum(fn($p) => $p->monto_pen);
                                        $saldo = $factura->monto_total_calculado - $totalPagadoPen;
                                    @endphp
                                    <tr>
                                        <td colspan="5" class="py-1 font-bold {{ $saldo <= 0 ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-400' }}">Saldo Pendiente:</td>
                                        <td class="py-1 text-right font-bold {{ $saldo <= 0 ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-400' }}">
                                            {{ number_format(max(0, $saldo), 2) }}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    @endif

                    <!-- Sección de Notas -->
                    @if($factura->nota)
                    <div class="mt-6 bg-yellow-50 dark:bg-yellow-900/20 border-2 border-yellow-300 dark:border-yellow-700 rounded-lg p-4">
                        <h4 class="font-bold text-lg text-yellow-800 dark:text-yellow-300 mb-3">📝 Notas</h4>
                        <div class="text-gray-800 dark:text-gray-200 whitespace-pre-wrap break-words">
                            {{ $factura->nota }}
                        </div>
                    </div>
                    @endif

                    <!-- Botón Enviar SUNAT (anulado momentáneamente) -->
                    <!-- <div class="mt-8 pt-4 border-t">
                        <form action="{{ route('sunat.enviar', $factura->id_factura) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-3 rounded">
                                Enviar a SUNAT (Manual)
                            </button>
                        </form>
                    </div> -->

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
