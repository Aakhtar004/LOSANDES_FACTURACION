<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#101c34"><title>Acceso · Los Andes</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="guest-body" x-data="shell" :class="{dark:dark}">
    <button type="button" class="btn ghost guest-theme" @click="toggleTheme" aria-label="Cambiar tema" x-text="dark?'☀':'☾'"></button>
    <main class="auth-wrap"><section class="card auth-card">
        <div class="row auth-brand"><div class="mark">LA</div><b>LOS ANDES DE AMÉRICA</b></div>
        @include('components.feedback')
        {{ $slot }}
    </section></main>
</body>
</html>
