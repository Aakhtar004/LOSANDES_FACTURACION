<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Logs del Sistema') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white dark:bg-gray-800 border text-sm">
                            <thead>
                                <tr class="bg-gray-200 dark:bg-gray-700">
                                    <th class="p-2 text-left">Fecha</th>
                                    <th class="p-2 text-left">Tipo</th>
                                    <th class="p-2 text-left">Usuario</th>
                                    <th class="p-2 text-left">Mensaje</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($logs as $log)
                                    <tr class="border-b dark:border-gray-700">
                                        <td class="p-2 whitespace-nowrap">{{ $log->created_at }}</td>
                                        <td class="p-2 font-bold text-red-500">{{ $log->tipo }}</td>
                                        <td class="p-2">{{ $log->usuario->nombre ?? 'Sistema' }}</td>
                                        <td class="p-2 break-all">{{ $log->mensaje }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        {{ $logs->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
