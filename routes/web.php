<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
//Controladores
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CambioContrasenaController;
use App\Http\Controllers\FormatoController;

use App\Http\Controllers\Estudiante\DashboardController;
use App\Http\Controllers\Estudiante\CartaAprobacionController;
use App\Http\Controllers\Estudiante\CartaRecomendacionController;
use App\Http\Controllers\Estudiante\PasantiaController;
use App\Http\Controllers\Estudiante\DocumentoController;
use App\Http\Controllers\Estudiante\NotificacionController;
use App\Http\Controllers\RegistroDeHorasController;

use App\Http\Controllers\Coordinador\PasantiaCoordinadorController;
use App\Http\Controllers\Coordinador\CartaAprobacionCoordinadorController;
use App\Http\Controllers\Coordinador\CartaRecomendacionCoordinadorController;
use App\Http\Controllers\Coordinador\DocumentoCoordinadorController;
use App\Http\Controllers\Coordinador\HomeController;
use App\Http\Controllers\Coordinador\ReglaRiesgoCoordinadorController;
use App\Http\Controllers\Coordinador\AlertaRiesgoCoordinadorController;

use App\Http\Controllers\Tutor\PasantiaTutorController;

// Página de inicio pública: descripción del sistema e inicio de sesión
Route::get('/', [AuthController::class, 'mostrarInicio'])
    ->name('inicio');

// Mostrar el formulario de inicio de sesión
Route::get('/login', [AuthController::class, 'mostrarLogin'])
    ->name('login');

// Procesar las credenciales
Route::post('/login', [AuthController::class, 'iniciarSesion'])
    ->middleware('throttle:5,1');

// Rutas que requieren una sesión autenticada
Route::middleware('auth')->group(function () {

    // Cambio obligatorio de la contraseña temporal (primer acceso).
    Route::get('/cambiar-contrasena', [
        CambioContrasenaController::class, 'mostrar'
    ])->name('contrasena.cambiar');

    Route::post('/cambiar-contrasena', [
        CambioContrasenaController::class, 'actualizar'
    ])->middleware('throttle:5,1')->name('contrasena.actualizar');

    // Dashboard del estudiante
    Route::get('/estudiante/home', function () {
        abort_unless(auth()->user()->rol === 'Estudiante', 403);
        return app(\App\Http\Controllers\Estudiante\DashboardController::class)
        ->index(request());
    })->name('estudiante.home');

    // Listado de cartas de aprobación del estudiante.
    Route::get('/estudiante/aceptacion', function () {
        abort_unless(auth()->user()->rol === 'Estudiante', 403);
        return app(\App\Http\Controllers\Estudiante\CartaAprobacionController::class)
        ->index();
    })->name('estudiante.aceptacion');

    //creación de carta de aprobación
    Route::get('/estudiante/aceptacion/crear', [
        CartaAprobacionController::class, 'create'
    ])->name('estudiante.aceptacion.crear');
    
    Route::post('/estudiante/aceptacion', [
        CartaAprobacionController::class, 'store'
    ])->name('estudiante.aceptacion.store');

    //editar carta de aprobación
    Route::get('/estudiante/aceptacion/{idCartaAprobacion}/editar', [
        CartaAprobacionController::class,
        'edit'
    ])->name('estudiante.aceptacion.editar');
    
    Route::put('/estudiante/aceptacion/{idCartaAprobacion}', [
         CartaAprobacionController::class,
         'update'
         ])->name('estudiante.aceptacion.update');

    //eliminar carta de aprobación
    Route::delete('/estudiante/aceptacion/{idCartaAprobacion}', [
        CartaAprobacionController::class,
        'destroy'
    ])->name('estudiante.aceptacion.eliminar');

        // Listado de cartas de aprobación del estudiante.
    Route::get('/estudiante/recomendacion', function () {
        abort_unless(auth()->user()->rol === 'Estudiante', 403);
        return app(\App\Http\Controllers\Estudiante\CartaRecomendacionController::class)
        ->index();
    })->name('estudiante.recomendacion');

    //creación de carta de recomendación
    Route::get('/estudiante/recomendacion/crear', [
        CartaRecomendacionController::class, 'create'
    ])->name('estudiante.recomendacion.crear');
    
    Route::post('/estudiante/recomendacion', [
        CartaRecomendacionController::class, 'store'
    ])->name('estudiante.recomendacion.store');

    //editar carta de recomendación
    Route::get('/estudiante/recomendacion/{idCartaRecomendacion}/editar', [
        CartaRecomendacionController::class,
        'edit'
    ])->name('estudiante.recomendacion.editar');
    
    Route::put('/estudiante/recomendacion/{idCartaRecomendacion}', [
         CartaRecomendacionController::class,
         'update'
         ])->name('estudiante.recomendacion.update');

    //eliminar carta de recomendación
    Route::delete('/estudiante/recomendacion/{idCartaRecomendacion}', [
        CartaRecomendacionController::class,
        'destroy'
    ])->name('estudiante.recomendacion.eliminar');
    
    // Rutas para el manejo de formatos del estudiante
    Route::get(
            '/estudiante/formatos',
            [FormatoController::class, 'formatosEstudiante']
    )->name('estudiante.formatos');
    
    Route::get(
        '/estudiante/formatos/{idFormato}/descargar',
        [FormatoController::class, 'descargarEstudiante']
    )->name('estudiante.formatos.descargar');

    Route::get(
    '/estudiante/cartas-recomendacion/{idCartaRecomendacion}/ver',
    [CartaRecomendacionController::class, 'verCarta']
    )->middleware('auth')->name('estudiante.recomendacion.verCarta');

    //ver las pasantias del estudiante
    Route::get('/estudiante/pasantias', 
    [PasantiaController::class, 'index'])
    ->name('estudiante.pasantias');

    //ver detalles de una pasantia
    Route::get(
    '/estudiante/pasantias/{idPasantia}',
    [PasantiaController::class, 'show']
    )->name('estudiante.pasantias.show');

    //gestión documental del estudiante
    Route::get('/estudiante/documentos',
    [DocumentoController::class, 'index'])
    ->name('estudiante.documentos');

    Route::post(
    '/estudiante/pasantias/{idPasantia}/documentos',
    [DocumentoController::class, 'store']
    )->name('estudiante.documentos.store');

    Route::get(
    '/estudiante/documentos/{idDocumento}',
    [DocumentoController::class, 'show']
    )->name('estudiante.documentos.show');

    Route::get(
    '/estudiante/documentos/versiones/{idHistorial}/descargar',
    [DocumentoController::class, 'descargar']
    )->name('estudiante.documentos.descargar');

    // Notificaciones internas del estudiante
    Route::get(
    '/estudiante/notificaciones',
    [NotificacionController::class, 'index']
    )->name('estudiante.notificaciones');

    Route::post(
    '/estudiante/notificaciones/leer-todas',
    [NotificacionController::class, 'marcarTodasLeidas']
    )->name('estudiante.notificaciones.leer-todas');

    Route::post(
    '/estudiante/notificaciones/{idNotificacion}/abrir',
    [NotificacionController::class, 'abrir']
    )->whereNumber('idNotificacion')->name('estudiante.notificaciones.abrir');

    // Registrar horas como estudiante.
    Route::post(
        '/estudiante/registro-horas',
        [RegistroDeHorasController::class, 'storeEstudiante']
    )->name('estudiante.registro-horas.store');


    // -------------------------------------------
    // |Aquí comienzan las rutas del coordinador.|
    // -------------------------------------------


    // Dashboard del coordinador
    Route::middleware('auth')->group(function () {
        Route::get('/coordinador/home', [
            HomeController::class,
            'index'
        ])->name('coordinador.home');
    });

    Route::get(
        '/coordinador/pasantias/{idPasantia}/documentos',
        [DocumentoCoordinadorController::class, 'documentosDePasantia']
    )->name('coordinador.pasantias.documentos');

    //rutas para el manejo de formatos del coordinador
    Route::get('/coordinador/formatos', [
        FormatoController::class,
        'index'
        ])->name('coordinador.formatos');
        
    Route::post('/coordinador/formatos', [
        FormatoController::class,
        'store'
    ])->name('coordinador.formatos.store');

    Route::put('/coordinador/formatos/{idFormato}', [
        FormatoController::class,
        'update'
    ])->name('coordinador.formatos.update');
        
    Route::get('/coordinador/formatos/{idFormato}/descargar', [
        FormatoController::class,
        'descargar'
    ])->name('coordinador.formatos.descargar');

    //rutas para el manejo de cartas de recomendación del coordinador
    Route::get('/coordinador/recomendacion', [
        CartaRecomendacionCoordinadorController::class,
        'index'
    ])->name('coordinador.recomendacion');

    //gestionar cartas de recomendacion
    Route::get(
    '/coordinador/cartas-recomendacion/{idCartaRecomendacion}',
    [CartaRecomendacionCoordinadorController::class, 'show']
    )->middleware('auth')->name('coordinador.recomendacion.show');

    Route::post(
    '/coordinador/cartas-recomendacion/{idCartaRecomendacion}/resolver',
    [CartaRecomendacionCoordinadorController::class, 'resolver']
    )->middleware('auth')->name('coordinador.recomendacion.resolver');

    // Listado de cartas de aprobación del coordinador
    Route::get('/coordinador/aceptacion', [
        CartaAprobacionCoordinadorController::class,
        'index'
        ])->name('coordinador.aceptacion');
        
        // Gestionar o consultar una carta de aprobación
        Route::get(
            '/coordinador/aceptacion/{idCartaAprobacion}/gestionar',[
                CartaAprobacionCoordinadorController::class,
                'gestionar'
        ])->name('coordinador.aceptacion.gestionar');

        // Resolver estado una carta de aprobación
        Route::post(
            '/coordinador/aceptacion/{idCartaAprobacion}/resolver',
            [
                CartaAprobacionCoordinadorController::class,
                'resolver'
            ])->name('coordinador.aceptacion.resolver');

        Route::post(
            '/coordinador/aceptacion/{idCartaAprobacion}/crear-pasantia',
            [PasantiaCoordinadorController::class, 'store']
            )->name('coordinador.aceptacion.pasantia.store');

        // Reenviar al tutor nuevo una contraseña temporal por correo.
        Route::post(
            '/coordinador/aceptacion/{idCartaAprobacion}/reenviar-credenciales',
            [PasantiaCoordinadorController::class, 'reenviarCredenciales']
            )->middleware('throttle:5,1')->name('coordinador.aceptacion.reenviar-credenciales');

    // Revisión de documentos de pasantías
    Route::get('/coordinador/documentos', [
        DocumentoCoordinadorController::class,
        'index'
    ])->name('coordinador.documentos');

    Route::get('/coordinador/documentos/{idDocumento}', [
        DocumentoCoordinadorController::class,
        'show'
    ])->name('coordinador.documentos.show');

    Route::post('/coordinador/documentos/{idDocumento}/revisar', [
        DocumentoCoordinadorController::class,
        'revisar'
    ])->name('coordinador.documentos.revisar');

    Route::get('/coordinador/documentos/versiones/{idHistorial}/descargar', [
        DocumentoCoordinadorController::class,
        'descargar'
    ])->name('coordinador.documentos.descargar');

    // Alertas y riesgos de las pasantías
    Route::get('/coordinador/alertas', [
        AlertaRiesgoCoordinadorController::class,
        'index'
    ])->name('coordinador.alertas');

    Route::get('/coordinador/alertas/{idPasantia}', [
        AlertaRiesgoCoordinadorController::class,
        'show'
    ])->whereNumber('idPasantia')->name('coordinador.alertas.show');

    // Reglas parametrizables del motor de riesgo
    Route::get('/coordinador/reglas', [
        ReglaRiesgoCoordinadorController::class,
        'index'
    ])->name('coordinador.reglas');

    Route::post('/coordinador/reglas', [
        ReglaRiesgoCoordinadorController::class,
        'store'
    ])->name('coordinador.reglas.store');

    Route::put('/coordinador/reglas/umbrales', [
        ReglaRiesgoCoordinadorController::class,
        'actualizarUmbrales'
    ])->name('coordinador.reglas.umbrales');

    Route::put('/coordinador/reglas/{idReglaRiesgo}', [
        ReglaRiesgoCoordinadorController::class,
        'update'
    ])->whereNumber('idReglaRiesgo')->name('coordinador.reglas.update');

        // -------------------------------------------
        // |Aquí comienzan las rutas del tutor.|
        // -------------------------------------------
        // Dashboard del tutor: indicadores y tarjetas de pasantías.
        Route::get('/tutor/home', [
            PasantiaTutorController::class,
            'index',
            ])->middleware('auth')->name('tutor.home');
            
        // Detalle de una pasantía.
        Route::get('/tutor/pasantias/{idPasantia}', [
            PasantiaTutorController::class,
            'show',
        ])->middleware('auth')->name('tutor.pasantias.show');

        // El tutor registra horas que quedan aprobadas.
        Route::post(
            '/tutor/pasantias/registrar-horas',
            [RegistroDeHorasController::class, 'storeTutor']
            )->name('tutor.registro-horas.store');
            
        // El tutor aprueba varios registros pendientes.
        Route::post(
            '/tutor/pasantias/{idPasantia}/aprobar-horas',
            [RegistroDeHorasController::class, 'aprobarMultiples']
        )->name('tutor.registro-horas.aprobar-multiples');

        Route::put(
            '/registros-horas/{idRegistro}',
            [RegistroDeHorasController::class, 'update']
        )->name('horas.update');
    
        // Cerrar sesión
        Route::post('/logout', [AuthController::class, 'cerrarSesion'])
            ->name('logout');
});
