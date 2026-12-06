<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Tests\TestCase;

class PaginaInicioTest extends TestCase
{
    private function usuario(string $rol): Usuario
    {
        $usuario = new Usuario();
        $usuario->forceFill([
            'credencial' => 'USR-1',
            'nombre' => 'Ana',
            'apellido' => 'López',
            'rol' => $rol,
        ]);

        return $usuario;
    }

    public function test_la_pagina_de_inicio_describe_el_sistema_y_enlaza_al_login(): void
    {
        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('Sistema de Gestión de')
            ->assertSee('Prácticas Profesionales')
            ->assertSee('Iniciar sesión')
            ->assertSee('href="' . route('login') . '"', false)
            ->assertDontSee('name="contrasena"', false);
    }

    public function test_el_boton_volver_del_login_lleva_a_la_pagina_de_inicio(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Volver')
            ->assertSee('href="' . route('inicio') . '"', false);
    }

    public function test_con_sesion_iniciada_la_pagina_de_inicio_ofrece_ir_al_panel(): void
    {
        $this->actingAs($this->usuario('Coordinador'))
            ->get(route('inicio'))
            ->assertOk()
            ->assertSee('Ir a mi panel')
            ->assertSee(route('coordinador.home'));
    }

    public function test_al_cerrar_sesion_se_regresa_a_la_pagina_de_inicio(): void
    {
        $this->actingAs($this->usuario('Estudiante'))
            ->post(route('logout'))
            ->assertRedirect(route('inicio'));
    }
}
