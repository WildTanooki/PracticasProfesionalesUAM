<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impide usar cualquier módulo mientras la cuenta tenga una
 * contraseña temporal. Solo se permite ver y enviar el formulario
 * de cambio de contraseña y cerrar sesión.
 */
class ForzarCambioContrasena
{
    private const RUTAS_PERMITIDAS = [
        'contrasena.cambiar',
        'contrasena.actualizar',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario
            || ! $usuario->debeCambiarContrasena
            || $request->routeIs(...self::RUTAS_PERMITIDAS)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Debes cambiar tu contraseña temporal antes de continuar.');
        }

        return redirect()->route('contrasena.cambiar');
    }
}
