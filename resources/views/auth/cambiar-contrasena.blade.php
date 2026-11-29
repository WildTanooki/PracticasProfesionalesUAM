<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar contraseña | Prácticas UAM</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col justify-between bg-white text-gray-800 antialiased">

    <header class="w-full p-6 flex justify-end">
        <img
            src="{{ asset('images/UAMturquesa.png') }}"
            alt="Logotipo de la Universidad Americana (UAM)"
            class="h-10 w-auto max-w-full object-contain"
        >
    </header>

    <main class="flex-grow flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-8 shadow-sm">

            <div class="mb-6 flex items-center space-x-3">
                <img
                    src="{{ asset('images/UAMturquesa.png') }}"
                    alt="Logotipo de la Universidad Americana (UAM)"
                    class="h-10 w-auto max-w-full object-contain"
                >
                <div class="h-8 w-px bg-gray-300"></div>
                <span class="text-xs font-bold uppercase leading-none tracking-wider text-[#4f959d]">
                    <span class="block text-[11px] font-bold tracking-normal">Primer acceso</span>
                    <span class="text-base font-extrabold tracking-tight">Nueva contraseña</span>
                </span>
            </div>

            <div class="mb-5 rounded-lg border border-sky-200 bg-sky-50 p-3 text-sm text-sky-800">
                Hola, <strong>{{ trim($usuario->nombre . ' ' . ($usuario->apellido ?? '')) }}</strong>.
                Estás usando una contraseña temporal. Para continuar debes crear tu propia contraseña.
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('contrasena.actualizar') }}" method="POST" class="space-y-4">
                @csrf

                <input type="text" name="credencial" value="{{ $usuario->credencial }}"
                       autocomplete="username" class="hidden" readonly aria-hidden="true" tabindex="-1">

                <div>
                    <label for="contrasenaActual" class="mb-1 block text-sm font-medium text-gray-700">
                        Contraseña temporal (la del correo):
                    </label>
                    <input type="password" id="contrasenaActual" name="contrasenaActual" required autofocus
                           autocomplete="current-password"
                           class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-gray-900 focus:border-[#4f959d] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#4f959d]">
                </div>

                <div>
                    <label for="contrasenaNueva" class="mb-1 block text-sm font-medium text-gray-700">
                        Nueva contraseña:
                    </label>
                    <input type="password" id="contrasenaNueva" name="contrasenaNueva" required minlength="10"
                           autocomplete="new-password"
                           class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-gray-900 focus:border-[#4f959d] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#4f959d]">
                    <p class="mt-1 text-xs text-gray-500">
                        Mínimo 10 caracteres, con mayúsculas, minúsculas y al menos un número.
                    </p>
                </div>

                <div>
                    <label for="contrasenaNueva_confirmation" class="mb-1 block text-sm font-medium text-gray-700">
                        Confirmar nueva contraseña:
                    </label>
                    <input type="password" id="contrasenaNueva_confirmation" name="contrasenaNueva_confirmation" required
                           autocomplete="new-password"
                           class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-gray-900 focus:border-[#4f959d] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#4f959d]">
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-[#4f959d] px-4 py-2.5 font-semibold text-white transition hover:bg-[#3b777e]">
                    Guardar y continuar
                </button>
            </form>

            <form action="{{ route('logout') }}" method="POST" class="mt-4 text-center">
                @csrf
                <button type="submit" class="text-sm font-semibold text-[#397985] hover:underline">
                    Cerrar sesión
                </button>
            </form>
        </div>
    </main>

    <footer class="w-full p-4 text-center text-xs text-gray-500">
        &copy; {{ date('Y') }} Prácticas UAM. Todos los derechos reservados.
    </footer>

</body>
</html>
