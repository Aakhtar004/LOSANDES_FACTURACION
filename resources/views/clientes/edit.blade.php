<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Editar Cliente') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    
                    <form action="{{ route('clientes.update', $cliente->id_cliente) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="mb-4">
                            <label for="ruc_cliente" class="block text-sm font-medium text-gray-700 dark:text-gray-300">RUC</label>
                            <input type="text" name="ruc_cliente" id="ruc_cliente" value="{{ old('ruc_cliente', $cliente->ruc_cliente) }}" class="form-input" required maxlength="20">
                            @error('ruc_cliente') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            <label for="nombre_cliente" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Razón Social</label>
                            <input type="text" name="nombre_cliente" id="nombre_cliente" value="{{ old('nombre_cliente', $cliente->nombre_cliente) }}" class="form-input" required>
                            @error('nombre_cliente') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center justify-end mt-4">
                            <a href="{{ route('clientes.index') }}" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 mr-4">Cancelar</a>
                            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Actualizar
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
