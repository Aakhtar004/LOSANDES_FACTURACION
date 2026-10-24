<x-app-layout>
    <div class="page-head"><div><h1>Clientes</h1><p class="subtitle">Directorio de clientes, consulta de RUC y mantenimiento de registros.</p></div><a class="btn primary" href="{{ route('clientes.create') }}"><x-icon name="plus"/> Nuevo cliente</a></div>
    <section class="card">
        <form class="card-b filterbar"><div class="field wide"><label for="search_term">Buscar por nombre o RUC</label><input class="control" id="search_term" name="search_term" type="search" value="{{ request('search_term') }}" placeholder="Buscar cliente..."></div><div class="field"><label for="sort_by">Ordenar por</label><select class="control" id="sort_by" name="sort_by"><option value="nombre_cliente">Razón social A–Z</option><option value="created_at" @selected(request('sort_by')==='created_at')>Más recientes</option></select></div><button class="btn primary"><x-icon name="search"/> Buscar</button><a class="btn sm" href="{{ route('clientes.index') }}">Limpiar</a></form>
        <div class="tablewrap"><table class="data-table"><thead><tr><th>RUC</th><th>Razón social</th><th>Estado</th><th>Facturas</th><th>Acciones</th></tr></thead><tbody>
            @forelse($clientes as $cliente)
                <tr><td><b>{{ $cliente->ruc_cliente }}</b></td><td>{{ $cliente->nombre_cliente }}</td><td><span class="badge {{ $cliente->estado?'good':'warn' }}">{{ $cliente->estado?'Activo':'Inactivo' }}</span></td><td>{{ $cliente->facturas_count }}</td><td><div class="actions"><a class="btn sm" href="{{ route('clientes.edit',$cliente) }}"><x-icon name="edit"/> Editar</a><form method="POST" action="{{ route($cliente->estado?'clientes.destroy':'clientes.reactivar',$cliente) }}" data-confirm="¿Confirmar el cambio de estado del cliente?">@csrf @method($cliente->estado?'DELETE':'PATCH')<button class="btn sm {{ $cliente->estado?'red':'' }}">{{ $cliente->estado?'Desactivar':'Reactivar' }}</button></form></div></td></tr>
            @empty<tr><td colspan="5"><div class="empty">No se encontraron clientes.</div></td></tr>@endforelse
        </tbody></table></div><div class="card-b pagination-row">{{ $clientes->links() }}</div>
    </section>
</x-app-layout>
