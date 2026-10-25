<aside class="sidebar" :class="{open:menu}" @keydown.escape.window="menu=false">
    <a href="{{ route('dashboard') }}" class="brand">
        <span class="brand-emblem"><x-brand-logo/></span>
        <span class="brand-copy"><b>{{ mb_strtoupper(config('branding.display_name')) }}</b><small>{{ mb_strtoupper(config('branding.institutional_name')) }}</small><em>{{ config('branding.system_name') }}</em></span>
    </a>
    <nav aria-label="Navegación principal">
        <div class="navgroup">Operaciones</div>
        <a class="nav {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><x-icon name="home"/><span>Panel de control</span></a>
        <a class="nav {{ request()->routeIs('facturas.*') ? 'active' : '' }}" href="{{ route('facturas.index') }}"><x-icon name="file"/><span>Facturas</span></a>
        <a class="nav {{ request()->routeIs('clientes.*') ? 'active' : '' }}" href="{{ route('clientes.index') }}"><x-icon name="users"/><span>Clientes</span></a>
        @role('ROL_ADMIN')
            <div class="navgroup">Supervisión</div>
            <a class="nav {{ request()->routeIs('auditoria.*') ? 'active' : '' }}" href="{{ route('auditoria.index') }}"><x-icon name="clock"/><span>Auditoría de costos</span></a>
            <a class="nav {{ request()->routeIs('logs.*') ? 'active' : '' }}" href="{{ route('logs.index') }}"><x-icon name="shield"/><span>Logs del sistema</span></a>
        @endrole
        <div class="navgroup">Cuenta</div>
        <a class="nav {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}"><x-icon name="settings"/><span>Mi perfil</span></a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav" type="submit"><x-icon name="logout"/><span>Cerrar sesión</span></button></form>
    </nav>
    <div class="sidebar-foot">
        <div class="avatarline">
            <div class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->nombre, 0, 2)) }}</div>
            <div><strong style="color:#fff">{{ auth()->user()->nombre }}</strong><div>{{ auth()->user()->getRoleNames()->join(', ') ?: 'Operaciones' }}</div></div>
        </div>
        <div class="footer-location">{{ config('branding.location') }}</div>
    </div>
</aside>
