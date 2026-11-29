<?php

namespace App\Services;

use App\Mail\CredencialesTutorMail;
use App\Models\Usuario;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Contraseñas temporales y envío de credenciales a tutores nuevos.
 *
 * La contraseña en texto plano solo existe en memoria mientras se
 * guarda (con hash) y se envía por correo; nunca se almacena ni se
 * muestra al coordinador.
 */
class CredencialesTutorService
{
    /**
     * Longitud de la contraseña temporal. Con 16 caracteres de un
     * alfabeto de 63 símbolos hay unas 63^16 (≈ 2^95) combinaciones.
     */
    public const LONGITUD = 16;

    /*
     * Se excluyen caracteres que se confunden al leer el correo
     * (0/O, 1/l/I) y símbolos que suelen dar problemas al copiar.
     */
    private const MAYUSCULAS = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const MINUSCULAS = 'abcdefghijkmnopqrstuvwxyz';
    private const NUMEROS = '23456789';
    private const SIMBOLOS = '!@#$%*?-_+=';

    /**
     * Generar una contraseña aleatoria con un generador criptográficamente
     * seguro (random_int). Incluye al menos una mayúscula, una minúscula,
     * un número y un símbolo, en posiciones aleatorias.
     */
    public function generarContrasenaTemporal(int $longitud = self::LONGITUD): string
    {
        $grupos = [
            self::MAYUSCULAS,
            self::MINUSCULAS,
            self::NUMEROS,
            self::SIMBOLOS,
        ];

        $todos = implode('', $grupos);

        $caracteres = [];

        // Un carácter obligatorio de cada grupo.
        foreach ($grupos as $grupo) {
            $caracteres[] = $grupo[random_int(0, strlen($grupo) - 1)];
        }

        // El resto se toma del alfabeto completo.
        for ($i = count($caracteres); $i < $longitud; $i++) {
            $caracteres[] = $todos[random_int(0, strlen($todos) - 1)];
        }

        // Mezcla Fisher-Yates con random_int para no dejar los
        // caracteres obligatorios siempre al inicio.
        for ($i = count($caracteres) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$caracteres[$i], $caracteres[$j]] = [$caracteres[$j], $caracteres[$i]];
        }

        return implode('', $caracteres);
    }

    /**
     * Asignar una nueva contraseña temporal a la cuenta y marcarla
     * para que el usuario deba cambiarla al iniciar sesión.
     *
     * Devuelve la contraseña en texto plano para poder enviarla.
     */
    public function asignarContrasenaTemporal(Usuario $usuario): string
    {
        $contrasena = $this->generarContrasenaTemporal();

        // El cast "hashed" del modelo guarda solo el hash (bcrypt).
        $usuario->contrasena = $contrasena;
        $usuario->debeCambiarContrasena = true;
        $usuario->save();

        return $contrasena;
    }

    /**
     * Enviar el correo con la credencial y la contraseña temporal.
     *
     * Si el servidor de correo falla, se registra el error en el log
     * (sin la contraseña) y se devuelve false para que el coordinador
     * pueda reenviar las credenciales más tarde.
     */
    public function enviarCredenciales(Usuario $usuario, string $contrasenaTemporal): bool
    {
        try {
            Mail::to($usuario->correo)->send(
                new CredencialesTutorMail($usuario, $contrasenaTemporal)
            );

            return true;
        } catch (Throwable $e) {
            Log::error('No se pudo enviar el correo de credenciales al tutor.', [
                'credencial' => $usuario->credencial,
                'correo' => $usuario->correo,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Generar una contraseña temporal nueva y enviarla por correo.
     */
    public function generarYEnviar(Usuario $usuario): bool
    {
        $contrasena = $this->asignarContrasenaTemporal($usuario);

        return $this->enviarCredenciales($usuario, $contrasena);
    }
}
