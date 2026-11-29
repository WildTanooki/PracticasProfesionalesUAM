<?php

namespace App\Http\Controllers\Coordinador;

use App\Http\Controllers\Controller;
use App\Models\CartaAprobacion;
use App\Models\CoordinacionAcademica;
use App\Models\Pasantia;
use App\Models\PracticaProfesional;
use App\Models\Tutor;
use App\Models\Usuario;
use App\Services\CredencialesTutorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PasantiaCoordinadorController extends Controller
{
    /**
     * Obtener la coordinación del usuario autenticado.
     */
    private function obtenerCoordinacion(): CoordinacionAcademica
    {
        $usuario = auth()->user();

        abort_unless(
            $usuario && $usuario->rol === 'Coordinador',
            403,
            'No tienes permiso para realizar esta operación.'
        );

        return CoordinacionAcademica::where(
            'credencial',
            $usuario->credencial
        )->firstOrFail();
    }

    /**
     * Aprobar una carta y crear su pasantía.
     */
    public function store(
        Request $request,
        $idCartaAprobacion,
        CredencialesTutorService $credenciales
    ) {
        $coordinacion = $this->obtenerCoordinacion();

        $tablaUsuarios = (new Usuario())->getTable();

        $datos = $request->validate([
            'idPractica' => [
                'required',
                'integer',
                'min:1',
            ],

            'horasRequeridas' => [
                'required',
                'integer',
                'min:1',
            ],

            'fechaInicio' => [
                'required',
                'date',
            ],

            'fechaFinEstimada' => [
                'required',
                'date',
                'after_or_equal:fechaInicio',
            ],

            'empresa' => [
                'required',
                'string',
                'max:50',
            ],

            'cargo' => [
                'required',
                'string',
                'max:50',
            ],

            'tipoTutor' => [
                'required',
                Rule::in(['existente', 'nuevo']),
            ],

            'idTutor' => [
                'required_if:tipoTutor,existente',
                'nullable',
                'string',
                'max:30',
            ],

            'credencialTutor' => [
                'required_if:tipoTutor,nuevo',
                'nullable',
                'string',
                'max:30',
                Rule::unique($tablaUsuarios, 'credencial'),
            ],

            'nombreTutor' => [
                'required_if:tipoTutor,nuevo',
                'nullable',
                'string',
                'max:30',
            ],

            'apellidoTutor' => [
                'required_if:tipoTutor,nuevo',
                'nullable',
                'string',
                'max:30',
            ],

            'telefonoTutor' => [
                'nullable',
                'string',
                'max:30',
            ],

            'correoTutor' => [
                'required_if:tipoTutor,nuevo',
                'nullable',
                'email',
                'max:100',
                Rule::unique($tablaUsuarios, 'correo'),
            ],

            '_formulario' => [
                'required',
                Rule::in(['crear_pasantia']),
            ],
        ], [
            'idPractica.required' =>
                'Debes seleccionar una práctica profesional pendiente.',

            'horasRequeridas.required' =>
                'Debes indicar las horas requeridas de la pasantía.',

            'fechaInicio.required' =>
                'Debes indicar la fecha de inicio.',

            'fechaFinEstimada.required' =>
                'Debes indicar la fecha de finalización estimada.',

            'fechaFinEstimada.after_or_equal' =>
                'La fecha de finalización no puede ser anterior a la fecha de inicio.',

            'empresa.required' =>
                'Debes indicar la empresa.',

            'cargo.required' =>
                'Debes indicar el puesto o cargo.',

            'tipoTutor.required' =>
                'Debes seleccionar cómo se asignará el tutor.',

            'credencialTutor.unique' =>
                'La credencial indicada ya está registrada.',

            'correoTutor.unique' =>
                'El correo indicado ya está registrado.',

        ]);

        /*
         * Si se registra un tutor nuevo, la transacción devuelve su
         * usuario y la contraseña temporal (en texto plano, solo en
         * memoria) para enviarla por correo una vez confirmados los datos.
         */
        $tutorNuevo = DB::transaction(function () use (
            $datos,
            $idCartaAprobacion,
            $coordinacion,
            $credenciales
        ) {
            $tutorNuevo = null;

            /*
             * Bloquear la carta para reducir el riesgo de que dos
             * solicitudes concurrentes la aprueben simultáneamente.
             */
            $carta = CartaAprobacion::where(
                'idCartaAprobacion',
                $idCartaAprobacion
            )
                ->whereHas(
                    'usuario.estudiante.planEstudios',
                    function ($query) use ($coordinacion) {
                        $query->where(
                            'idCarrera',
                            $coordinacion->idCarrera
                        );
                    }
                )
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array(
                $carta->estadoAprobacion,
                ['Pendiente', 'A corregir'],
                true
            )) {
                throw ValidationException::withMessages([
                    'carta' =>
                        'Esta carta ya fue aprobada, rechazada o no está disponible para gestión.',
                ]);
            }

            if ($carta->horasPropuestas === null) {
                throw ValidationException::withMessages([
                    'horasRequeridas' =>
                        'La carta no tiene horas propuestas registradas.',
                ]);
            }

            // Evitar crear más de una pasantía asociada a la misma carta.
            if (Pasantia::where(
                'idCartaAprobacion',
                $carta->idCartaAprobacion
            )->exists()) {
                throw ValidationException::withMessages([
                    'carta' =>
                        'Esta carta ya tiene una pasantía asociada.',
                ]);
            }

            /*
             * La práctica debe pertenecer al estudiante de la carta
             * y continuar en estado Pendiente.
             */
            $practica = PracticaProfesional::where(
                'idPractica',
                $datos['idPractica']
            )
                ->where('cif', $carta->credencial)
                ->where('estadoPractica', 'Pendiente')
                ->lockForUpdate()
                ->first();

            if (!$practica) {
                throw ValidationException::withMessages([
                    'idPractica' =>
                        'La práctica seleccionada no pertenece a este estudiante o ya no está pendiente.',
                ]);
            }

            /*
             * Seleccionar un tutor existente o registrar uno nuevo.
             */
            if ($datos['tipoTutor'] === 'existente') {
                $tutor = Tutor::where(
                    'idTutor',
                    $datos['idTutor']
                )
                    ->where('estadoTutor', 'Activo')
                    ->first();

                if (!$tutor) {
                    throw ValidationException::withMessages([
                        'idTutor' =>
                            'El tutor seleccionado no existe o no está activo.',
                    ]);
                }
            } else {
                /*
                 * Contraseña temporal aleatoria y distinta para cada
                 * cuenta. El coordinador no la conoce: se guarda con
                 * hash y se envía únicamente al correo del tutor.
                 */
                $contrasenaTemporal = $credenciales->generarContrasenaTemporal();

                $usuarioTutor = Usuario::create([
                    'credencial' => $datos['credencialTutor'],
                    'nombre' => $datos['nombreTutor'],
                    'apellido' => $datos['apellidoTutor'],
                    'telefono' => $datos['telefonoTutor'] ?? null,
                    'correo' => $datos['correoTutor'],
                    'contrasena' => $contrasenaTemporal,
                    'rol' => 'Tutor',
                    // Debe cambiar la contraseña en su primer acceso.
                    'estado' => Usuario::ESTADO_TEMPORAL,
                ]);

                $tutorNuevo = [
                    'usuario' => $usuarioTutor,
                    'contrasena' => $contrasenaTemporal,
                ];

                $tutor = Tutor::create([
                    'idTutor' => $usuarioTutor->credencial,
                    'credencial' => $usuarioTutor->credencial,
                    'estadoTutor' => 'Activo',
                ]);
            }

            /*
             * Crear la pasantía con los datos finales del formulario.
             * El estado inicial siempre se asigna en el servidor.
             */
            Pasantia::create([
                'idPractica' => $practica->idPractica,
                'idCartaAprobacion' => $carta->idCartaAprobacion,
                'idTutor' => $tutor->idTutor,

                'estado' => 'En progreso',
                'horasRequeridas' => $datos['horasRequeridas'],
                'horasAcumuladas' => 0,

                'fechaInicio' => $datos['fechaInicio'],
                'fechaFinEstimada' => $datos['fechaFinEstimada'],

                'empresa' => $datos['empresa'],
                'cargo' => $datos['cargo'],
            ]);

            /*
             * Aprobar la carta solo después de crear correctamente
             * la pasantía. Si algo falla, la transacción se revierte.
             */
            $carta->estadoAprobacion = 'Aprobada';
            $carta->save();

            return $tutorNuevo;
        });

        $mensaje = 'La carta fue aprobada y la pasantía se creó correctamente.';

        if (! $tutorNuevo) {
            return redirect()
                ->route('coordinador.aceptacion')
                ->with('success', $mensaje);
        }

        /*
         * El correo se envía después de confirmar la transacción: si el
         * servidor de correo falla, la cuenta y la pasantía ya quedaron
         * creadas y el coordinador puede reenviar las credenciales.
         */
        $enviado = $credenciales->enviarCredenciales(
            $tutorNuevo['usuario'],
            $tutorNuevo['contrasena']
        );

        if ($enviado) {
            return redirect()
                ->route('coordinador.aceptacion')
                ->with(
                    'success',
                    $mensaje . ' Se enviaron las credenciales de acceso al correo '
                        . $tutorNuevo['usuario']->correo . '.'
                );
        }

        return redirect()
            ->route('coordinador.aceptacion.gestionar', $idCartaAprobacion)
            ->with('success', $mensaje)
            ->with(
                'error',
                'La cuenta del tutor se creó, pero no fue posible enviar el correo con sus credenciales. '
                    . 'Revisa la configuración de correo y usa el botón "Reenviar credenciales al tutor".'
            );
    }

    /**
     * Generar una nueva contraseña temporal para el tutor de la pasantía
     * y volver a enviarla por correo.
     *
     * Solo se permite mientras el tutor no haya establecido su propia
     * contraseña, para no invalidar una cuenta que ya está en uso.
     */
    public function reenviarCredenciales(
        $idCartaAprobacion,
        CredencialesTutorService $credenciales
    ) {
        $coordinacion = $this->obtenerCoordinacion();

        $carta = CartaAprobacion::where(
            'idCartaAprobacion',
            $idCartaAprobacion
        )
            ->whereHas(
                'usuario.estudiante.planEstudios',
                function ($query) use ($coordinacion) {
                    $query->where(
                        'idCarrera',
                        $coordinacion->idCarrera
                    );
                }
            )
            ->with('pasantia.tutor.usuario')
            ->firstOrFail();

        $usuarioTutor = $carta->pasantia?->tutor?->usuario;

        $volver = redirect()->route(
            'coordinador.aceptacion.gestionar',
            $idCartaAprobacion
        );

        if (! $usuarioTutor) {
            return $volver->with(
                'error',
                'Esta carta no tiene una pasantía con tutor asignado.'
            );
        }

        if (! $usuarioTutor->debeCambiarContrasena) {
            return $volver->with(
                'error',
                'El tutor ya estableció su propia contraseña; no es necesario reenviar credenciales.'
            );
        }

        if (! $credenciales->generarYEnviar($usuarioTutor)) {
            return $volver->with(
                'error',
                'No fue posible enviar el correo. Revisa la configuración de correo e inténtalo de nuevo.'
            );
        }

        return $volver->with(
            'success',
            'Se generó una nueva contraseña temporal y se envió al correo '
                . $usuarioTutor->correo . '.'
        );
    }
}
