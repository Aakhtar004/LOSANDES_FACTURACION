<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Clientes') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    <div class="flex justify-between mb-4">
                        <h3 class="text-lg">Lista de Clientes</h3>
                        <a href="{{ route('clientes.create') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            Nuevo Cliente
                        </a>
                    </div>

                    @if ($message = Session::get('success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                            <span class="block sm:inline">{{ $message }}</span>
                        </div>
                    @endif

                    {{-- Panel de filtro --}}
                    <div class="mb-4 p-4 bg-gray-100 dark:bg-gray-700 rounded-lg">
                        <form method="GET" action="{{ route('clientes.index') }}">
                            <div class="flex flex-wrap gap-4 items-end">
                                {{-- Buscar por nombre --}}
                                <div class="flex-1 min-w-48">
                                    <label class="block text-sm font-medium mb-1">Buscar por nombre</label>
                                    <input type="text"
                                           name="search_term"
                                           value="{{ request('search_term') }}"
                                           placeholder="Ej: Amancay..."
                                           class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:border-gray-500 dark:text-white py-2 px-3">
                                </div>

                                {{-- Ordenar por --}}
                                <div class="flex-1 min-w-36">
                                    <label class="block text-sm font-medium mb-1">Ordenar por</label>
                                    <select name="sort_by" class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:border-gray-500">
                                        <option value="nombre_cliente" {{ request('sort_by', 'nombre_cliente') === 'nombre_cliente' ? 'selected' : '' }}>Nombre A-Z</option>
                                        <option value="created_at" {{ request('sort_by') === 'created_at' ? 'selected' : '' }}>Más Recientes</option>
                                    </select>
                                </div>

                                {{-- Orden asc/desc --}}
                                <div class="flex-1 min-w-36">
                                    <label class="block text-sm font-medium mb-1">Orden</label>
                                    <select name="sort_order" class="w-full rounded-md border-gray-300 dark:bg-gray-600 dark:border-gray-500">
                                        <option value="asc" {{ request('sort_order', 'asc') === 'asc' ? 'selected' : '' }}>Ascendente</option>
                                        <option value="desc" {{ request('sort_order') === 'desc' ? 'selected' : '' }}>Descendente</option>
                                    </select>
                                </div>

                                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded whitespace-nowrap">
                                    Aplicar Filtro
                                </button>

                                @if(request()->filled('search_term') || request()->filled('sort_by'))
                                <a href="{{ route('clientes.index') }}" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded whitespace-nowrap">
                                    Quitar Filtro
                                </a>
                                @endif
                            </div>

                            @if(request()->filled('search_term'))
                            <p class="mt-2 text-sm text-blue-600 dark:text-blue-400">
                                Buscando: <strong>"{{ request('search_term') }}"</strong> — {{ $clientes->total() }} resultado(s)
                            </p>
                            @endif
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="py-2 px-4 border-b text-left">RUC</th>
                                    <th class="py-2 px-4 border-b text-left">Razón Social</th>
                                    <th class="py-2 px-4 border-b text-left">Estado</th>
                                    <th class="py-2 px-4 border-b text-left">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clientes as $cliente)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-750">
                                        <td class="py-2 px-4 border-b">{{ $cliente->ruc_cliente }}</td>
                                        <td class="py-2 px-4 border-b">{{ $cliente->nombre_cliente }}</td>
                                        <td class="py-2 px-4 border-b">
                                            <span class="{{ $cliente->estado ? 'badge-success' : 'badge-danger' }}">
                                                {{ $cliente->estado ? 'Activo' : 'Inactivo' }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-4 border-b">
                                            <a href="{{ route('clientes.edit', $cliente->id_cliente) }}" class="text-indigo-600 hover:text-indigo-900 mr-2">Editar</a>
                                            <form action="{{ route('clientes.destroy', $cliente->id_cliente) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900" onclick="return confirm('¿Seguro que desea desactivar este cliente?')">
                                                    Desactivar
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $clientes->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
