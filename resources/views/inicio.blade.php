<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio | Prácticas UAM</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-white text-gray-800 antialiased">

    {{-- Encabezado --}}
    <header class="w-full border-b border-gray-100">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ route('inicio') }}" class="flex items-center space-x-3">
                <img
                    src="{{ asset('images/UAMturquesa.png') }}"
                    alt="Logotipo de la Universidad Americana (UAM)"
                    class="h-10 w-auto object-contain"
                >
                <div class="hidden h-8 w-px bg-gray-300 sm:block"></div>
                <span class="hidden text-xs font-bold tracking-wider text-[#4f959d] uppercase leading-none sm:inline">
                    <span class="block text-[11px] font-bold tracking-normal">Sistema de</span>
                    <span class="text-base font-extrabold tracking-tight">Prácticas</span>
                </span>
            </a>

            @if ($rutaPanel)
                <a href="{{ $rutaPanel }}"
                   class="whitespace-nowrap rounded-lg bg-[#4f959d] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#3b777e]">
                    Ir a mi panel
                </a>
            @else
                <a href="#acceso"
                   class="whitespace-nowrap rounded-lg border border-[#4f959d] px-4 py-2 text-sm font-semibold text-[#4f959d] transition hover:bg-[#4f959d] hover:text-white">
                    Iniciar sesión
                </a>
            @endif
        </div>
    </header>

    <main class="flex-grow">
        {{-- Presentación + acceso --}}
        <section class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-12 px-6 py-12 md:grid-cols-2 md:py-16">

            {{-- Descripción del sistema --}}
            <div>
                <span class="inline-block rounded-full bg-[#4f959d]/10 px-3 py-1 text-xs font-semibold text-[#3b777e]">
                    Universidad Americana · UAM
                </span>

                <h1 class="mt-4 text-3xl font-extrabold leading-tight text-gray-900 sm:text-4xl">
                    Sistema de Gestión de
                    <span class="text-[#4f959d]">Prácticas Profesionales</span>
                </h1>

                <p class="mt-4 text-base leading-relaxed text-gray-600">
                    Plataforma institucional para acompañar las prácticas profesionales de los
                    estudiantes de la UAM, desde la solicitud de la carta de aceptación hasta la
                    entrega del informe final. Reúne en un solo lugar los documentos, el registro
                    de horas y el seguimiento de cada pasantía.
                </p>

                <img
                    src="{{ asset('images/jobimage.jpg') }}"
                    alt="Ilustración Prácticas UAM"
                    class="mt-8 hidden w-full max-w-sm h-auto md:block"
                >
            </div>

            {{-- Tarjeta de acceso --}}
            <div id="acceso" class="w-full max-w-md justify-self-center rounded-2xl border border-gray-200 bg-white p-8 shadow-sm md:justify-self-end">
                <div class="flex items-center space-x-3 mb-6">
                    <img
                        src="{{ asset('images/UAMturquesa.png') }}"
                        alt="Logotipo de la Universidad Americana (UAM)"
                        class="h-10 w-auto object-contain"
                    >
                    <div class="h-8 w-px bg-gray-300"></div>
                    <span class="text-xs font-bold tracking-wider text-[#4f959d] uppercase leading-none">
                        <span class="block text-[11px] font-bold tracking-normal">Acceso</span>
                        <span class="text-base font-extrabold tracking-tight">Usuarios</span>
                    </span>
                </div>

                @if ($rutaPanel)
                    <p class="text-sm text-gray-600">
                        Ya iniciaste sesión como
                        <span class="font-semibold text-gray-900">{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</span>.
                    </p>
                    <a href="{{ $rutaPanel }}"
                       class="mt-6 block w-full rounded-lg bg-[#4f959d] px-4 py-2.5 text-center font-semibold text-white transition hover:bg-[#3b777e]">
                        Ir a mi panel
                    </a>
                @else
                    <p class="mb-5 text-sm text-gray-500">
                        Ingresa con la credencial y contraseña asignadas por la universidad.
                    </p>
                    @include('auth.partials.formulario-login')
                @endif
            </div>
        </section>

        {{-- Qué ofrece el sistema a cada rol --}}
        <section class="border-t border-gray-100 bg-slate-50">
            <div class="mx-auto max-w-6xl px-6 py-12">
                <h2 class="text-xl font-bold text-gray-900">¿Qué puedes hacer en el sistema?</h2>
                <p class="mt-1 text-sm text-gray-500">Cada usuario accede a las funciones de su rol.</p>

                <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-bold uppercase tracking-wide text-[#4f959d]">Estudiantes</p>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">
                            Solicitan cartas de aceptación y recomendación, suben los documentos de su
                            pasantía y registran sus horas de práctica.
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-bold uppercase tracking-wide text-[#4f959d]">Coordinación</p>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">
                            Revisa y aprueba solicitudes y documentos, da seguimiento a cada pasantía y
                            recibe alertas de riesgo según reglas configurables.
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-bold uppercase tracking-wide text-[#4f959d]">Tutores</p>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">
                            Consultan las pasantías asignadas, validan las horas registradas y
                            acompañan el avance de sus estudiantes.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="w-full p-4 text-center text-xs text-gray-500">
        &copy; {{ date('Y') }} Prácticas UAM. Todos los derechos reservados.
    </footer>

</body>
</html>
