{{--
    Formulario de inicio de sesión reutilizable.
    Se usa en la página de inicio (/) y en la pantalla de login (/login).
    Parámetros:
      - $autofocus (bool): enfocar el campo de usuario al cargar.
      - $mostrarVolver (bool): mostrar el botón "Volver" hacia la página de inicio.
--}}
@php
    $autofocus = $autofocus ?? false;
    $mostrarVolver = $mostrarVolver ?? false;
@endphp

{{-- Manejo de errores --}}
@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 border border-red-200">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<form action="{{ url('/login') }}" method="POST">
    @csrf

    {{-- Campo Usuario / Credencial --}}
    <div class="mb-4">
        <label for="credencial" class="mb-1 block text-sm font-medium text-gray-700">
            Usuario:
        </label>
        <input
            type="text"
            id="credencial"
            name="credencial"
            value="{{ old('credencial') }}"
            required
            @if ($autofocus) autofocus @endif
            autocomplete="username"
            class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-gray-900 focus:border-[#4f959d] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#4f959d]"
        >
    </div>

    {{-- Campo Contraseña --}}
    <div class="mb-6">
        <label for="contrasena" class="mb-1 block text-sm font-medium text-gray-700">
            Contraseña:
        </label>
        <input
            type="password"
            id="contrasena"
            name="contrasena"
            required
            autocomplete="current-password"
            class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-gray-900 focus:border-[#4f959d] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#4f959d]"
        >
    </div>

    {{-- Botones --}}
    <div class="flex items-center space-x-4">
        @if ($mostrarVolver)
            <a
                href="{{ route('inicio') }}"
                class="w-1/2 rounded-lg bg-[#4f959d]/80 px-4 py-2.5 text-center font-semibold text-white transition hover:bg-[#4f959d]"
            >
                Volver
            </a>
        @endif
        <button
            type="submit"
            class="{{ $mostrarVolver ? 'w-1/2' : 'w-full' }} rounded-lg bg-[#4f959d] px-4 py-2.5 font-semibold text-white transition hover:bg-[#3b777e]"
        >
            Acceder
        </button>
    </div>
</form>
