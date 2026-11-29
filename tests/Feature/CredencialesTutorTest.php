<?php

namespace Tests\Feature;

use App\Mail\CredencialesTutorMail;
use App\Models\Usuario;
use App\Services\CredencialesTutorService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Contraseña temporal del tutor creado por el coordinador:
 * generación, envío por correo, reenvío y cambio obligatorio
 * en el primer inicio de sesión.
 */
class CredencialesTutorTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $coordinador;

    protected function beforeRefreshingDatabase(): void
    {
        $pdo = DB::connection()->getPdo();

        $crear = method_exists($pdo, 'createCollation')
            ? 'createCollation'
            : 'sqliteCreateCollation';

        $pdo->{$crear}('utf8mb4_0900_as_cs', 'strcmp');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->crearEsquema();

        $this->crearDatos();

        $this->coordinador = Usuario::find('COORD-1');
    }

    private function crearEsquema(): void
    {
        Schema::create('usuarios', function (Blueprint $tabla) {
            $tabla->string('credencial', 30)->primary();
            $tabla->string('nombre', 30);
            $tabla->string('apellido', 30)->nullable();
            $tabla->string('telefono', 30)->nullable();
            $tabla->string('correo', 100)->unique();
            $tabla->string('contrasena');
            $tabla->string('rol');
            $tabla->string('estado', 20)->default('Activo');
        });

        Schema::create('carrera', function (Blueprint $tabla) {
            $tabla->increments('idCarrera');
            $tabla->string('nombre', 50);
        });

        Schema::create('coordinacion_academica', function (Blueprint $tabla) {
            $tabla->string('idCoordinador', 30)->primary();
            $tabla->string('credencial', 30)->unique();
            $tabla->unsignedInteger('idCarrera');
        });

        Schema::create('plan_de_estudios', function (Blueprint $tabla) {
            $tabla->string('idPlanEstudios', 30)->primary();
            $tabla->unsignedInteger('idCarrera');
        });

        Schema::create('estudiante', function (Blueprint $tabla) {
            $tabla->increments('estudianteID');
            $tabla->string('credencial', 30)->unique();
            $tabla->string('idPlanEstudios', 30);
        });

        Schema::create('tutor', function (Blueprint $tabla) {
            $tabla->string('idTutor', 30)->primary();
            $tabla->string('credencial', 30);
            $tabla->string('estadoTutor', 20)->default('Activo');
        });

        Schema::create('cartaaprobacion', function (Blueprint $tabla) {
            $tabla->increments('idCartaAprobacion');
            $tabla->string('credencial', 30);
            $tabla->string('estadoAprobacion', 30)->default('Pendiente');
            $tabla->unsignedInteger('horasPropuestas')->nullable();
            $tabla->string('nombreTutor', 30)->nullable();
            $tabla->string('apellidoTutor', 30)->nullable();
            $tabla->string('correoTutor', 100)->nullable();
        });

        Schema::create('practicaprofesional', function (Blueprint $tabla) {
            $tabla->increments('idPractica');
            $tabla->unsignedInteger('horasRequeridas');
            $tabla->string('estadoPractica', 30)->default('Pendiente');
            $tabla->string('cif', 30);
        });

        Schema::create('pasantia', function (Blueprint $tabla) {
            $tabla->increments('idPasantia');
            $tabla->unsignedInteger('idPractica');
            $tabla->unsignedInteger('idCartaAprobacion')->nullable();
            $tabla->string('estado', 30)->default('Pendiente');
            $tabla->unsignedInteger('horasRequeridas');
            $tabla->unsignedInteger('horasAcumuladas')->default(0);
            $tabla->date('fechaInicio')->nullable();
            $tabla->date('fechaFinEstimada')->nullable();
            $tabla->string('idTutor', 30)->nullable();
            $tabla->string('empresa', 50);
            $tabla->string('cargo', 50);
        });
    }

    private function crearDatos(): void
    {
        foreach ([
            ['COORD-1', 'Coordinador'],
            ['EST-1', 'Estudiante'],
        ] as [$credencial, $rol]) {
            DB::table('usuarios')->insert([
                'credencial' => $credencial,
                'nombre' => $credencial,
                'correo' => strtolower($credencial) . '@uam.test',
                'contrasena' => bcrypt('secreto'),
                'rol' => $rol,
            ]);
        }

        DB::table('coordinacion_academica')->insert([
            'idCoordinador' => 'C1',
            'credencial' => 'COORD-1',
            'idCarrera' => 1,
        ]);

        DB::table('carrera')->insert(['idCarrera' => 1, 'nombre' => 'Ing. en Sistemas']);
        DB::table('plan_de_estudios')->insert(['idPlanEstudios' => 'P1', 'idCarrera' => 1]);
        DB::table('estudiante')->insert(['credencial' => 'EST-1', 'idPlanEstudios' => 'P1']);

        DB::table('cartaaprobacion')->insert([
            'idCartaAprobacion' => 1,
            'credencial' => 'EST-1',
            'horasPropuestas' => 240,
        ]);

        DB::table('practicaprofesional')->insert([
            'idPractica' => 1,
            'horasRequeridas' => 240,
            'cif' => 'EST-1',
        ]);
    }

    private function datosPasantiaConTutorNuevo(array $cambios = []): array
    {
        return array_merge([
            '_formulario' => 'crear_pasantia',
            'idPractica' => 1,
            'horasRequeridas' => 240,
            'fechaInicio' => '2026-12-01',
            'fechaFinEstimada' => '2027-03-01',
            'empresa' => 'Empresa Solaris',
            'cargo' => 'Desarrollador',
            'tipoTutor' => 'nuevo',
            'credencialTutor' => 'TUT-NUEVO',
            'nombreTutor' => 'Roberto',
            'apellidoTutor' => 'Morales',
            'correoTutor' => 'roberto@empresa.test',
        ], $cambios);
    }

    private function crearPasantiaConTutorNuevo(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->coordinador)->post(
            route('coordinador.aceptacion.pasantia.store', 1),
            $this->datosPasantiaConTutorNuevo()
        );
    }

    /**
     * Contraseña enviada en el correo capturado por Mail::fake().
     */
    private function contrasenaEnviada(): string
    {
        $contrasena = null;

        Mail::assertSent(CredencialesTutorMail::class, function ($correo) use (&$contrasena) {
            $contrasena = $correo->contrasenaTemporal;

            return true;
        });

        return $contrasena;
    }

    public function test_la_contrasena_temporal_es_larga_variada_y_distinta_cada_vez(): void
    {
        $servicio = app(CredencialesTutorService::class);

        $generadas = [];

        foreach (range(1, 200) as $_) {
            $contrasena = $servicio->generarContrasenaTemporal();

            $this->assertSame(16, strlen($contrasena));
            $this->assertMatchesRegularExpression('/[A-Z]/', $contrasena);
            $this->assertMatchesRegularExpression('/[a-z]/', $contrasena);
            $this->assertMatchesRegularExpression('/[0-9]/', $contrasena);
            $this->assertMatchesRegularExpression('/[^A-Za-z0-9]/', $contrasena);
            // Sin caracteres que se confunden al leer.
            $this->assertDoesNotMatchRegularExpression('/[0O1lI]/', $contrasena);

            $generadas[] = $contrasena;
        }

        $this->assertCount(200, array_unique($generadas));
    }

    public function test_crear_tutor_genera_contrasena_temporal_y_envia_correo(): void
    {
        Mail::fake();

        $this->crearPasantiaConTutorNuevo()
            ->assertRedirect(route('coordinador.aceptacion'))
            ->assertSessionHas('success', fn ($mensaje) => str_contains($mensaje, 'roberto@empresa.test'));

        $tutor = Usuario::find('TUT-NUEVO');

        $this->assertNotNull($tutor);
        $this->assertSame('Tutor', $tutor->rol);
        $this->assertTrue($tutor->debeCambiarContrasena);
        $this->assertSame('Temporal', $tutor->estado);
        $this->assertDatabaseHas('tutor', ['idTutor' => 'TUT-NUEVO']);
        $this->assertDatabaseHas('pasantia', ['idTutor' => 'TUT-NUEVO']);

        Mail::assertSent(CredencialesTutorMail::class, function ($correo) use ($tutor) {
            return $correo->hasTo('roberto@empresa.test')
                // Se guarda solo el hash, nunca el texto plano.
                && $tutor->contrasena !== $correo->contrasenaTemporal
                && Hash::check($correo->contrasenaTemporal, $tutor->contrasena);
        });
    }

    public function test_el_correo_muestra_la_credencial_y_la_contrasena(): void
    {
        $tutor = new Usuario([
            'credencial' => 'TUT-9',
            'nombre' => 'Roberto',
            'apellido' => 'Morales',
            'correo' => 'roberto@empresa.test',
        ]);

        $correo = new CredencialesTutorMail($tutor, 'Ab3$xY7!kLm9-Pq2');

        $correo->assertSeeInHtml('TUT-9');
        $correo->assertSeeInHtml('Ab3$xY7!kLm9-Pq2');
        $correo->assertSeeInText('Contraseña temporal: Ab3$xY7!kLm9-Pq2');
        $correo->assertSeeInHtml(route('login'));
    }

    public function test_el_coordinador_ya_no_escribe_la_contrasena_del_tutor(): void
    {
        Mail::fake();

        $this->actingAs($this->coordinador)->post(
            route('coordinador.aceptacion.pasantia.store', 1),
            $this->datosPasantiaConTutorNuevo(['contrasenaTutor' => 'Elegida123'])
        );

        $tutor = Usuario::find('TUT-NUEVO');

        $this->assertFalse(Hash::check('Elegida123', $tutor->contrasena));
    }

    public function test_si_falla_el_correo_la_cuenta_se_crea_y_se_ofrece_reenviar(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP no disponible'));

        $this->crearPasantiaConTutorNuevo()
            ->assertRedirect(route('coordinador.aceptacion.gestionar', 1))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('pasantia', ['idTutor' => 'TUT-NUEVO']);
        $this->assertDatabaseHas('cartaaprobacion', [
            'idCartaAprobacion' => 1,
            'estadoAprobacion' => 'Aprobada',
        ]);
        $this->assertTrue(Usuario::find('TUT-NUEVO')->debeCambiarContrasena);

        $this->actingAs($this->coordinador)
            ->get(route('coordinador.aceptacion.gestionar', 1))
            ->assertOk()
            ->assertSee('Reenviar credenciales al tutor');
    }

    public function test_reenviar_genera_una_contrasena_nueva_e_invalida_la_anterior(): void
    {
        Mail::fake();

        $this->crearPasantiaConTutorNuevo();
        $primera = $this->contrasenaEnviada();

        Mail::fake();

        $this->actingAs($this->coordinador)
            ->post(route('coordinador.aceptacion.reenviar-credenciales', 1))
            ->assertRedirect(route('coordinador.aceptacion.gestionar', 1))
            ->assertSessionHas('success');

        $segunda = $this->contrasenaEnviada();
        $tutor = Usuario::find('TUT-NUEVO');

        $this->assertNotSame($primera, $segunda);
        $this->assertFalse(Hash::check($primera, $tutor->contrasena));
        $this->assertTrue(Hash::check($segunda, $tutor->contrasena));
    }

    public function test_no_se_reenvia_si_el_tutor_ya_cambio_su_contrasena(): void
    {
        Mail::fake();

        $this->crearPasantiaConTutorNuevo();

        Usuario::find('TUT-NUEVO')->update(['estado' => 'Activo']);

        Mail::fake();

        $this->actingAs($this->coordinador)
            ->post(route('coordinador.aceptacion.reenviar-credenciales', 1))
            ->assertSessionHas('error');

        Mail::assertNothingSent();
    }

    public function test_solo_el_coordinador_puede_reenviar_credenciales(): void
    {
        Mail::fake();

        $this->actingAs(Usuario::find('EST-1'))
            ->post(route('coordinador.aceptacion.reenviar-credenciales', 1))
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_el_tutor_debe_cambiar_la_contrasena_antes_de_entrar_a_los_modulos(): void
    {
        Mail::fake();

        $this->crearPasantiaConTutorNuevo();
        $temporal = $this->contrasenaEnviada();

        // Inicia sesión con la contraseña temporal recibida.
        $this->post('/login', [
            'credencial' => 'TUT-NUEVO',
            'contrasena' => $temporal,
        ])->assertRedirect(route('contrasena.cambiar'));

        // Cualquier módulo lo devuelve al cambio de contraseña.
        $this->get(route('tutor.home'))
            ->assertRedirect(route('contrasena.cambiar'));

        $this->get(route('contrasena.cambiar'))
            ->assertOk()
            ->assertSee('Nueva contraseña');

        // Establece su nueva contraseña.
        $this->post(route('contrasena.actualizar'), [
            'contrasenaActual' => $temporal,
            'contrasenaNueva' => 'MiClaveSegura2026',
            'contrasenaNueva_confirmation' => 'MiClaveSegura2026',
        ])->assertRedirect(route('tutor.home'));

        $tutor = Usuario::find('TUT-NUEVO');

        $this->assertFalse($tutor->debeCambiarContrasena);
        $this->assertSame('Activo', $tutor->estado);
        $this->assertTrue(Hash::check('MiClaveSegura2026', $tutor->contrasena));
        $this->assertFalse(Hash::check($temporal, $tutor->contrasena));

        // Ya no se le redirige al cambio de contraseña.
        $this->get(route('contrasena.cambiar'))
            ->assertRedirect(route('tutor.home'));
    }

    public function test_el_cambio_valida_la_contrasena_temporal_y_la_nueva(): void
    {
        Mail::fake();

        $this->crearPasantiaConTutorNuevo();
        $temporal = $this->contrasenaEnviada();
        $tutor = Usuario::find('TUT-NUEVO');

        $this->actingAs($tutor)
            ->from(route('contrasena.cambiar'))
            ->post(route('contrasena.actualizar'), [
                'contrasenaActual' => 'incorrecta',
                'contrasenaNueva' => 'MiClaveSegura2026',
                'contrasenaNueva_confirmation' => 'MiClaveSegura2026',
            ])->assertSessionHasErrors('contrasenaActual');

        $this->actingAs($tutor)
            ->from(route('contrasena.cambiar'))
            ->post(route('contrasena.actualizar'), [
                'contrasenaActual' => $temporal,
                'contrasenaNueva' => 'corta',
                'contrasenaNueva_confirmation' => 'corta',
            ])->assertSessionHasErrors('contrasenaNueva');

        $this->actingAs($tutor)
            ->from(route('contrasena.cambiar'))
            ->post(route('contrasena.actualizar'), [
                'contrasenaActual' => $temporal,
                'contrasenaNueva' => 'MiClaveSegura2026',
                'contrasenaNueva_confirmation' => 'OtraClave2026',
            ])->assertSessionHasErrors('contrasenaNueva');

        $this->assertTrue($tutor->fresh()->debeCambiarContrasena);
    }

    public function test_las_cuentas_existentes_no_tienen_que_cambiar_la_contrasena(): void
    {
        $this->post('/login', [
            'credencial' => 'COORD-1',
            'contrasena' => 'secreto',
        ])->assertRedirect(route('coordinador.home'));
    }
}
