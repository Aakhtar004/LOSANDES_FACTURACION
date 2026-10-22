<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        
        {{-- Datos Laravel para JavaScript --}}
        @php
            $laravelData = [
                'errors' => $errors->any() ? $errors->all() : [],
                'successMessage' => session('success'),
                'errorMessage' => session('error'),
                'authUser' => auth()->check() ? auth()->user()->only(['id_usuario', 'nombre', 'email']) : null
            ];
        @endphp
        <script id="laravel-data" type="application/json">@json($laravelData)</script>
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white dark:bg-gray-800 shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
        <!-- CSRF keep-alive + detección de sesión expirada -->
        <script>
            (function () {
                const INTERVAL_MS   = 30 * 60 * 1000; // verificar cada 30 min
                const LOGIN_URL     = '/login';
                let sessionExpired  = false;

                function showExpiryBanner() {
                    if (sessionExpired) return;
                    sessionExpired = true;
                    const banner = document.createElement('div');
                    banner.style.cssText = [
                        'position:fixed','top:0','left:0','right:0','z-index:99999',
                        'background:#dc2626','color:#fff','text-align:center',
                        'padding:14px 16px','font-size:15px','font-weight:600',
                        'box-shadow:0 2px 8px rgba(0,0,0,.4)'
                    ].join(';');
                    banner.innerHTML = '⚠️ Tu sesión ha expirado. Redirigiendo al inicio de sesión'
                        + '&nbsp;<span id="csrf-countdown">en 5 segundos</span>…';
                    document.body.prepend(banner);

                    let secs = 5;
                    const tick = setInterval(() => {
                        secs--;
                        const el = document.getElementById('csrf-countdown');
                        if (el) el.textContent = 'en ' + secs + ' segundo' + (secs !== 1 ? 's' : '');
                        if (secs <= 0) {
                            clearInterval(tick);
                            window.location.href = LOGIN_URL + '?expired=1';
                        }
                    }, 1000);
                }

                async function refreshCsrf() {
                    try {
                        const res = await fetch('/csrf-refresh', {
                            method: 'GET',
                            headers: { 'Accept': 'application/json' },
                            credentials: 'same-origin',
                            redirect: 'manual'   // no seguir redirect automáticamente
                        });

                        // Si la sesión expiró, Laravel redirige a /login (status 0 o 302)
                        if (res.type === 'opaqueredirect' || res.status === 401 || res.status === 419) {
                            showExpiryBanner();
                            return;
                        }

                        if (res.ok) {
                            const data = await res.json();
                            if (data.token) {
                                document.querySelector('meta[name="csrf-token"]')
                                    ?.setAttribute('content', data.token);
                            }
                        }
                    } catch (e) { /* error de red — no hacer nada */ }
                }

                setInterval(refreshCsrf, INTERVAL_MS);
            })();
        </script>
    </body>
</html>
