<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Cambio obligatorio de la contraseña temporal en el primer acceso.
 */
class CambioContrasenaController extends Controller
{
    public function mostrar(Request $request)
    {
        $usuario = $request->user();

        // Si ya no tiene contraseña temporal, no hay nada que cambiar aquí.
        if (! $usuario->debeCambiarContrasena) {
            return redirect()->to(self::rutaInicio($usuario->rol));
        }

        return view('auth.cambiar-contrasena', compact('usuario'));
    }

    public function actualizar(Request $request)
    {
        $usuario = $request->user();

        if (! $usuario->debeCambiarContrasena) {
            return redirect()->to(self::rutaInicio($usuario->rol));
        }

        $datos = $request->validate([
            'contrasenaActual' => ['required', 'string'],
            'contrasenaNueva' => [
                'required',
                'string',
                'confirmed',
                'max:255',
                Password::min(10)->letters()->mixedCase()->numbers(),
            ],
        ], [
            'contrasenaActual.required' =>
                'Debes escribir la contraseña temporal que recibiste por correo.',
            'contrasenaNueva.required' =>
                'Debes escribir tu nueva contraseña.',
            'contrasenaNueva.confirmed' =>
                'La confirmación no coincide con la nueva contraseña.',
            'contrasenaNueva.min' =>
                'La nueva contraseña debe tener al menos :min caracteres.',
            'contrasenaNueva.password.letters' =>
                'La nueva contraseña debe incluir al menos una letra.',
            'contrasenaNueva.password.mixed' =>
                'La nueva contraseña debe incluir mayúsculas y minúsculas.',
            'contrasenaNueva.password.numbers' =>
                'La nueva contraseña debe incluir al menos un número.',
        ]);

        if (! Hash::check($datos['contrasenaActual'], $usuario->contrasena)) {
            return back()->withErrors([
                'contrasenaActual' => 'La contraseña temporal no es correcta.',
            ]);
        }

        if (Hash::check($datos['contrasenaNueva'], $usuario->contrasena)) {
            return back()->withErrors([
                'contrasenaNueva' => 'La nueva contraseña debe ser distinta de la temporal.',
            ]);
        }

        $usuario->contrasena = $datos['contrasenaNueva'];
        $usuario->debeCambiarContrasena = false;
        $usuario->save();

        // Nuevo identificador de sesión tras cambiar la contraseña.
        $request->session()->regenerate();

        return redirect()
            ->to(self::rutaInicio($usuario->rol))
            ->with('success', 'Tu contraseña se actualizó correctamente.');
    }

    /**
     * Página de inicio de cada rol.
     */
    public static function rutaInicio(string $rol): string
    {
        return match ($rol) {
            'Estudiante' => route('estudiante.home'),
            'Coordinador' => route('coordinador.home'),
            'Tutor' => route('tutor.home'),
            default => route('login'),
        };
    }
}
