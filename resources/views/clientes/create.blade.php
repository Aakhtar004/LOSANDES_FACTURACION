<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Nuevo Cliente') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">

                    <form action="{{ route('clientes.store') }}" method="POST">
                        @csrf

                        {{-- RUC + botón Buscar --}}
                        <div class="mb-4">
                            <label for="ruc_cliente" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                RUC
                            </label>
                            <div class="flex gap-2 mt-1">
                                <input type="text"
                                       name="ruc_cliente"
                                       id="ruc_cliente"
                                       class="form-input flex-1"
                                       maxlength="11"
                                       placeholder="Ej: 20100123330"
                                       required
                                       value="{{ old('ruc_cliente') }}"
                                       inputmode="numeric"
                                       pattern="\d{11}"
                                       x-bind:value="ruc"
                                       x-on:input="ruc = $event.target.value">
                                <button type="button"
                                        id="btn-buscar-ruc"
                                        onclick="buscarRuc()"
                                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2 rounded flex items-center gap-2 min-w-max">
                                    <span id="btn-buscar-texto">🔍 Buscar</span>
                                    <svg id="btn-buscar-spinner" class="hidden animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                </button>
                            </div>
                            @error('ruc_cliente')
                                <span class="text-red-500 text-xs">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Resultado de la consulta --}}
                        <div id="ruc-resultado" class="mb-4 hidden">
                            <div id="ruc-info" class="bg-green-50 dark:bg-green-900/20 border border-green-300 dark:border-green-700 rounded-lg p-4 text-sm space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-green-700 dark:text-green-300" id="ruc-nombre"></span>
                                    <span id="ruc-badge-estado" class="px-2 py-0.5 rounded-full text-xs font-bold"></span>
                                    <span id="ruc-badge-condicion" class="px-2 py-0.5 rounded-full text-xs font-bold"></span>
                                </div>
                                <p class="text-gray-600 dark:text-gray-400" id="ruc-direccion"></p>
                            </div>
                        </div>

                        {{-- Error de consulta --}}
                        <div id="ruc-error" class="mb-4 hidden">
                            <div class="bg-red-50 dark:bg-red-900/20 border border-red-300 dark:border-red-700 rounded-lg p-4 text-sm text-red-700 dark:text-red-300" id="ruc-error-texto"></div>
                        </div>

                        {{-- Razón Social --}}
                        <div class="mb-4">
                            <label for="nombre_cliente" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Razón Social
                            </label>
                            <input type="text"
                                   name="nombre_cliente"
                                   id="nombre_cliente"
                                   class="form-input mt-1 block w-full"
                                   required
                                   value="{{ old('nombre_cliente') }}"
                                   placeholder="Se rellenará al buscar el RUC o ingrésalo manualmente">
                            @error('nombre_cliente')
                                <span class="text-red-500 text-xs">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex items-center justify-end mt-6">
                            <a href="{{ route('clientes.index') }}" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 mr-4">Cancelar</a>
                            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded">
                                Guardar Cliente
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <script>
        async function buscarRuc() {
            const rucInput = document.getElementById('ruc_cliente');
            const ruc = rucInput.value.trim();

            // Validar formato antes de enviar
            if (!/^\d{11}$/.test(ruc)) {
                mostrarError('El RUC debe tener exactamente 11 dígitos numéricos.');
                return;
            }

            setLoading(true);
            ocultarResultados();

            try {
                const resp = await fetch(`/api/ruc/${ruc}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const json = await resp.json();

                if (!resp.ok || !json.success) {
                    mostrarError(json.error || 'No se pudo consultar el RUC. Intente nuevamente.');
                    return;
                }

                const d = json.data;

                // Rellenar campo Razón Social
                document.getElementById('nombre_cliente').value = d.nombre ?? '';

                // Mostrar info
                document.getElementById('ruc-nombre').textContent = d.nombre ?? '';

                // Badge estado (Activo → verde, otro → amarillo)
                const badgeEstado = document.getElementById('ruc-badge-estado');
                badgeEstado.textContent = d.estado ?? '';
                badgeEstado.className = d.estado === 'Activo'
                    ? 'px-2 py-0.5 rounded-full text-xs font-bold bg-green-200 text-green-800'
                    : 'px-2 py-0.5 rounded-full text-xs font-bold bg-yellow-200 text-yellow-800';

                // Badge condición (Habido → verde, otro → rojo)
                const badgeCond = document.getElementById('ruc-badge-condicion');
                badgeCond.textContent = d.condicion ?? '';
                badgeCond.className = d.condicion === 'Habido'
                    ? 'px-2 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800'
                    : 'px-2 py-0.5 rounded-full text-xs font-bold bg-red-200 text-red-800';

                // Dirección
                const partes = [d.direccion, d.distrito, d.provincia, d.region].filter(Boolean);
                document.getElementById('ruc-direccion').textContent = partes.join(', ');

                document.getElementById('ruc-resultado').classList.remove('hidden');

            } catch (e) {
                mostrarError('Error de red. Verifica tu conexión e intenta nuevamente.');
            } finally {
                setLoading(false);
            }
        }

        function mostrarError(msg) {
            document.getElementById('ruc-error-texto').textContent = msg;
            document.getElementById('ruc-error').classList.remove('hidden');
            document.getElementById('ruc-resultado').classList.add('hidden');
        }

        function ocultarResultados() {
            document.getElementById('ruc-resultado').classList.add('hidden');
            document.getElementById('ruc-error').classList.add('hidden');
        }

        function setLoading(loading) {
            const btn = document.getElementById('btn-buscar-ruc');
            const texto = document.getElementById('btn-buscar-texto');
            const spinner = document.getElementById('btn-buscar-spinner');
            btn.disabled = loading;
            texto.textContent = loading ? 'Buscando...' : '🔍 Buscar';
            spinner.classList.toggle('hidden', !loading);
        }

        // Limpiar resultado si el usuario modifica el RUC
        document.getElementById('ruc_cliente').addEventListener('input', function () {
            document.getElementById('ruc-resultado').classList.add('hidden');
            document.getElementById('ruc-error').classList.add('hidden');
        });
    </script>
</x-app-layout>
