<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Página de inicio pública: descripción del sistema y acceso.
     * Si ya hay una sesión activa, ofrece ir directo al panel del rol.
     */
    public function mostrarInicio()
    {
        $rutaPanel = null;

        if (Auth::check()) {
            $rutaPanel = match (Auth::user()->rol) {
                'Estudiante' => route('estudiante.home'),
                'Coordinador' => route('coordinador.home'),
                'Tutor' => route('tutor.home'),
                default => null,
            };
        }

        return view('inicio', ['rutaPanel' => $rutaPanel]);
    }

    public function mostrarLogin()
    {
        return view('auth.login');
    }

    public function iniciarSesion(Request $request)
    {
        $datos = $request->validate([
            'credencial' => ['required', 'string'],
            'contrasena' => ['required', 'string'],
        ]);

        $credenciales = [
            'credencial' => $datos['credencial'],
            'password' => $datos['contrasena'],
        ];

        if (! Auth::attempt($credenciales)) {
            return back()
                ->withErrors([
                    'credencial' => 'La credencial o la contraseña son incorrectas.',
                ])
                ->onlyInput('credencial');
        }

        // Renovar el identificador de sesión después del login
        $request->session()->regenerate();


        
        $usuario = Auth::user();

        // Primer acceso con contraseña temporal: cambiarla antes de continuar.
        if ($usuario->debeCambiarContrasena
            && in_array($usuario->rol, ['Estudiante', 'Coordinador', 'Tutor'], true)) {
            return redirect()->route('contrasena.cambiar');
        }

        // Por ahora solo está habilitado el dashboard del estudiante
        if ($usuario->rol === 'Estudiante') {
            return redirect()->route('estudiante.home');
        }

        if ($usuario->rol === 'Coordinador') {
            return redirect()->route('coordinador.home');
        }

        if ($usuario->rol === 'Tutor') {
            return redirect()->route('tutor.home');
        }

        // No mantener abierta una sesión si el rol aún no tiene ruta
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors([
                'credencial' => 'El acceso para este rol todavía no está configurado.',
            ]);
    }

    public function cerrarSesion(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inicio');
    }
}
