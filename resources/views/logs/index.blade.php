<x-app-layout>
    <div class="page-head"><div><h1>Logs del sistema</h1><p class="subtitle">Eventos administrativos y acciones de usuario.</p></div><span class="badge warn">Solo administrador</span></div>
    <section class="card">
        <form class="card-b logs-toolbar"><div class="field"><label for="logs-q">Filtrar registros</label><input class="control" id="logs-q" name="q" type="search" value="{{ request('q') }}" placeholder="Tipo, usuario, mensaje..."></div><span class="badge blue">{{ $logs->total() }} evento(s)</span><button class="btn primary"><x-icon name="search"/> Filtrar</button></form>
        <div class="tablewrap"><table class="data-table"><thead><tr><th>Fecha</th><th>Tipo</th><th>Usuario</th><th>Mensaje</th></tr></thead><tbody>
            @forelse($logs as $log)<tr><td>{{ $log->created_at }}</td><td><span class="badge blue">{{ $log->tipo }}</span></td><td>{{ $log->usuario?->nombre ?? 'Sistema' }}</td><td>{{ $log->mensaje }}</td></tr>@empty<tr><td colspan="4"><div class="empty">No hay registros.</div></td></tr>@endforelse
        </tbody></table></div><div class="card-b pagination-row">{{ $logs->links() }}</div>
    </section>
</x-app-layout>
