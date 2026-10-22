<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-800 dark:text-white leading-tight flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-8 h-8 text-blue-600">
                <path d="M3 3v18h18"/>
                <path d="M18 17V9"/>
                <path d="M13 17V5"/>
                <path d="M8 17v-3"/>
            </svg>
            {{ __('Panel de Control') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- KPIs -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <!-- Facturas del Día -->
                <div class="card-stats-blue">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 text-blue-500 mr-4">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Facturas Hoy</p>
                            <p class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['facturas_dia'] }}</p>
                        </div>
                    </div>
                </div>



                <!-- ANULACION MOMENTANEA DE Pendientes SUNAT -->
                <!-- <div class="card-stats-orange">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-orange-100 text-orange-500 mr-4">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Pendientes SUNAT</p>
                            <p class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['pendientes_sunat'] }}</p>
                        </div>
                    </div>
                </div> -->

                <!-- Clientes Activos -->
                <div class="card-stats-purple">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-100 text-purple-500 mr-4">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Clientes Activos</p>
                            <p class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['clientes_activos'] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Últimas Facturas -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-xl">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-bold mb-4 flex items-center">
                         <svg class="h-5 w-5 mr-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                         </svg>
                        Actividad Reciente
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm text-left">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                                <tr>
                                    <th class="px-6 py-3">ID</th>
                                    <th class="px-6 py-3">Cliente</th>
                                    <th class="px-6 py-3">Fecha</th>
                                    <th class="px-6 py-3 text-right">Monto</th>
                                    <th class="px-6 py-3 text-center">Estado</th>
                                    <th class="px-6 py-3 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stats['ultimas_facturas'] as $factura)
                                <tr class="table-row">
                                    <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">#{{ $factura->id_factura }}</td>
                                    <td class="px-6 py-4">{{ $factura->cliente->nombre_cliente }}</td>
                                    <td class="px-6 py-4 text-gray-500">{{ $factura->fecha_emision }}</td>
                                    <td class="px-6 py-4 text-right font-bold">${{ number_format($factura->monto_total_calculado, 2) }}</td>
                                    <!-- ANULACION MOMENTANEA DE SUNAT -->
                                    <!-- <td class="px-6 py-4 text-center">
                                        <span class="{{ $factura->estado_sunat == 'Pendiente' ? 'badge-warning' : 'badge-info' }}">
                                            {{ $factura->estado_sunat }}
                                        </span>
                                    </td> -->
                                    <td class="px-6 py-4 text-center">
                                        <a href="{{ route('facturas.show', $factura->id_factura) }}" class="text-blue-600 hover:text-blue-900">Ver</a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">No hay facturas registradas.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                     <div class="mt-4 text-right">
                        <a href="{{ route('facturas.index') }}" class="text-sm text-blue-600 hover:underline">Ver todas las facturas &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
