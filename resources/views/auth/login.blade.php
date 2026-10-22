<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if(request('expired'))
    <div class="mb-4 px-4 py-3 rounded bg-yellow-100 border border-yellow-400 text-yellow-800 text-sm font-medium">
        ⚠️ Tu sesión expiró por inactividad. Por favor vuelve a iniciar sesión.
    </div>
    @endif

    <div class="flex flex-col items-center justify-center mb-6">
        <img src="{{ asset('images/logo-andes.png') }}" 
             alt="Logo Los Andes" 
             class="h-24 w-auto object-contain mix-blend-multiply mb-4">
        <h1 class="text-3xl font-bold text-gray-800 dark:text-white mb-2 tracking-tight">Sistema de Facturación</h1>
        <p class="text-gray-500 dark:text-gray-400 text-sm">Ingrese sus credenciales para acceder</p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Correo Electrónico')" class="dark:text-gray-300" />
            <x-text-input id="email" class="block mt-1 w-full dark:bg-gray-800 dark:border-gray-600 dark:text-gray-200 focus:ring-blue-500" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="admin@admin.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Contraseña')" class="dark:text-gray-300" />
            <x-text-input id="password" class="block mt-1 w-full dark:bg-gray-800 dark:border-gray-600 dark:text-gray-200 focus:ring-blue-500"
                            type="password"
                            name="password"
                            required autocomplete="current-password" 
                            placeholder="••••••••" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="form-checkbox" name="remember">
                <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">{{ __('Recordarme') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="link-underline" href="{{ route('password.request') }}">
                    {{ __('¿Olvidaste tu contraseña?') }}
                </a>
            @endif

            <x-primary-button class="ms-3 bg-blue-600 hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900">
                {{ __('Ingresar al Sistema') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
