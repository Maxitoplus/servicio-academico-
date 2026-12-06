<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class IntegracionEscolarTest extends TestCase
{
    private User $admin;
    private User $cajero;
    private User $tutor;
    private User $alumno;
    private User $docente;
    private int $a;
    private int $b;
    private int $i;
    private int $j;
    private int $g;
    private int $gm;
    private int $gmOtro;
    private int $concepto;
    private int $cargo;
    private int $cargoOtro;

    protected function setUp(): void
    {
        parent::setUp();
        // Barrera antes de cualquier migración: nunca acceder a MariaDB de desarrollo.
        $cfg = config('database.connections.sqlite');
        if (!app()->environment('testing') || app()->configurationIsCached()
            || config('database.default') !== 'sqlite' || ($cfg['driver'] ?? null) !== 'sqlite'
            || ($cfg['database'] ?? null) !== ':memory:' || !empty($cfg['url'])) {
            throw new RuntimeException('Pruebas detenidas: se requiere SQLite en memoria, sin caché de configuración.');
        }
        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException('Habilita pdo_sqlite en el PHP de pruebas.');
        }
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->withoutVite();
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-05 12:00:00', 'America/Monterrey'));
        $this->admin = $this->cuenta('administrador');
        $this->cajero = $this->cuenta('cajero');
        $this->tutor = $this->cuenta('tutor');
        $this->alumno = $this->cuenta('alumno');
        $this->docente = $this->cuenta('docente');
        $c = $this->crear('ciclos_escolares', ['nombre' => '2026-2027','fecha_inicio' => '2026-08-01','fecha_fin' => '2027-07-31','activo' => true]);
        $this->g = $this->crear('grupos', ['ciclo_escolar_id' => $c,'grado' => 3,'nombre_grupo' => 'A','capacidad' => 1]);
        $g2 = $this->crear('grupos', ['ciclo_escolar_id' => $c,'grado' => 3,'nombre_grupo' => 'B','capacidad' => 30]);
        $this->a = $this->crear('alumnos', ['matricula' => 'TEST-A','nombres' => 'Persona Alfa','apellido_paterno' => 'Prueba','estatus' => 'Activo','user_id' => $this->alumno->id]);
        $this->b = $this->crear('alumnos', ['matricula' => 'TEST-B','nombres' => 'Persona Beta','apellido_paterno' => 'Prueba','estatus' => 'Activo']);
        $this->i = $this->crear('inscripciones', ['alumno_id' => $this->a,'grupo_id' => $this->g,'fecha_inscripcion' => '2026-09-01','estatus' => 'Activa']);
        $this->j = $this->crear('inscripciones', ['alumno_id' => $this->b,'grupo_id' => $g2,'fecha_inscripcion' => '2026-09-01','estatus' => 'Activa']);
        $t = $this->crear('tutores', ['nombres' => 'Tutor','apellido_paterno' => 'Prueba','user_id' => $this->tutor->id]);
        $this->crear('alumno_tutor', ['alumno_id' => $this->a,'tutor_id' => $t,'parentesco' => 'Tutor legal','es_principal' => true]);
        $d = $this->crear('docentes', ['numero_empleado' => 'TEST-D1','nombres' => 'Docente','apellidos' => 'Prueba','estatus' => 'Activo','user_id' => $this->docente->id]);
        $d2 = $this->crear('docentes', ['numero_empleado' => 'TEST-D2','nombres' => 'Otro','apellidos' => 'Prueba','estatus' => 'Activo']);
        $m = $this->crear('materias', ['clave' => 'TEST-M1','nombre' => 'Matemáticas prueba','activa' => true]);
        $this->gm = $this->crear('grupo_materias', ['grupo_id' => $this->g,'materia_id' => $m,'docente_id' => $d]);
        $this->gmOtro = $this->crear('grupo_materias', ['grupo_id' => $g2,'materia_id' => $m,'docente_id' => $d2]);
        $this->concepto = $this->crear('conceptos_pago', ['nombre' => 'Colegiatura prueba','importe' => '2000.00','activo' => true]);
        $this->cargo = $this->crear('cargos_escolares', ['inscripcion_id' => $this->i,'concepto_pago_id' => $this->concepto,'concepto' => 'Colegiatura prueba','periodo' => '2026-12','referencia' => 'TEST-C1','importe' => '2000.00','vence' => '2026-12-15','creado_por' => $this->admin->id]);
        $this->cargoOtro = $this->crear('cargos_escolares', ['inscripcion_id' => $this->j,'concepto_pago_id' => $this->concepto,'concepto' => 'Colegiatura prueba','periodo' => '2026-12','referencia' => 'TEST-C2','importe' => '2000.00','vence' => '2026-12-15','creado_por' => $this->admin->id]);
    }

    private function crear(string $tabla, array $datos): int
    {
        return DB::table($tabla)->insertGetId($datos + ['created_at' => now(),'updated_at' => now()]);
    }

    private function cuenta(string $rol, bool $confirmada = true, bool $activa = true): User
    {
        $u = new User();
        $u->forceFill(['name' => 'Cuenta '.$rol,'email' => $rol.'-'.uniqid().'@example.test','password' => Hash::make('Solo-Pruebas-123!'),'rol' => $rol,'activo' => $activa,'two_factor_secret' => $confirmada ? encrypt('TEST-NO-REAL') : null,'two_factor_confirmed_at' => $confirmada ? now() : null])->save();
        return $u;
    }

    private function datosCargo(array $cambios = []): array
    {
        return array_replace(['inscripcion_id' => $this->i,'concepto_pago_id' => $this->concepto,'periodo' => '2027-01','vence' => '2027-01-10'], $cambios);
    }

    private function datosPago(string $monto, string $letra): array
    {
        return ['importe' => $monto,'metodo_pago' => 'Efectivo','token_pago' => str_repeat($letra, 22)];
    }

    public function test_visitante_no_accede_a_datos(): void
    {
        $this->get('/alumnos')->assertRedirect(route('login'));
        $this->get('/finanzas')->assertRedirect(route('login'));
    }

    public function test_cuenta_sin_2fa_no_accede(): void
    {
        $this->actingAs($this->cuenta('administrador', false))->get('/alumnos')->assertRedirect(route('two-factor.setup'));
    }

    public function test_cuenta_inactiva_es_expulsada(): void
    {
        $this->actingAs($this->cuenta('secretaria', true, false))->get('/alumnos')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_roles_no_pueden_ejecutar_operaciones_administrativas(): void
    {
        $this->actingAs($this->tutor)->get('/alumnos')->assertForbidden();
        $this->get('/usuarios')->assertForbidden();
        $this->postJson('/finanzas/cargos', $this->datosCargo())->assertForbidden();
        $this->actingAs($this->cajero)->postJson('/finanzas/conceptos', ['nombre' => 'No autorizado','importe' => '100'])->assertForbidden();
        $this->assertDatabaseCount('cargos_escolares', 2);
    }

    public function test_portales_rechazan_alumnos_y_cargos_ajenos(): void
    {
        foreach ([$this->tutor,$this->alumno] as $u) {
            $this->actingAs($u)->get(($u->rol === 'tutor' ? '/tutor' : '/mi-expediente').'?alumno='.$this->b)->assertNotFound();
            $this->get('/mi-expediente/cargos/'.$this->cargoOtro.'/pdf')->assertNotFound();
            $this->get('/mi-expediente?inscripcion='.$this->j)->assertStatus($u->rol === 'tutor' ? 403 : 404);
        }
    }

    public function test_archivo_escolar_privado_requiere_rol(): void
    {
        $path = 'alumnos/documentos/test.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 prueba');
        DB::table('alumnos')->where('id', $this->a)->update(['documento_path' => $path]);
        $url = '/alumnos/'.$this->a.'/archivo/documento';
        $this->actingAs($this->tutor)->get($url)->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertOk()->assertDownload('documento-'.$this->a.'.pdf');
    }

    public function test_cargo_rechaza_fecha_pasada_periodo_ajeno_y_duplicado(): void
    {
        $this->actingAs($this->cajero);
        $this->postJson('/finanzas/cargos', $this->datosCargo(['vence' => '2026-12-04']))->assertUnprocessable()->assertJsonValidationErrors('vence');
        $this->postJson('/finanzas/cargos', $this->datosCargo(['periodo' => '2028-01']))->assertUnprocessable()->assertJsonValidationErrors('periodo');
        $this->postJson('/finanzas/cargos', $this->datosCargo(['periodo' => '2026-12']))->assertUnprocessable()->assertJsonValidationErrors('periodo');
        $this->assertDatabaseCount('cargos_escolares', 2);
        $this->postJson('/finanzas/cargos', $this->datosCargo())->assertRedirect();
        $this->assertDatabaseCount('cargos_escolares', 3);
        $this->assertDatabaseHas('bitacora_operaciones', ['accion' => 'cargo.creado','usuario_id' => $this->cajero->id]);
    }

    public function test_abonos_cancelacion_sobrepago_y_reenvio(): void
    {
        $this->actingAs($this->cajero);
        $url = '/finanzas/cargos/'.$this->cargo.'/pagar';
        foreach (['0','-1','1.001','2000.01'] as $monto) {
            $this->postJson($url, $this->datosPago($monto, 'A'))->assertUnprocessable()->assertJsonValidationErrors('importe');
        }
        $this->assertDatabaseCount('pagos', 0);
        $this->postJson($url, $this->datosPago('500.00', 'A'))->assertRedirect();
        $this->postJson($url, $this->datosPago('500.00', 'A'))->assertUnprocessable()->assertJsonValidationErrors('importe');
        $this->postJson($url, $this->datosPago('1500.01', 'B'))->assertUnprocessable()->assertJsonValidationErrors('importe');
        $this->postJson($url, $this->datosPago('1500.00', 'B'))->assertRedirect();
        $this->assertEquals(2000, DB::table('pagos')->where('cargo_id', $this->cargo)->where('estatus', 'Pagado')->sum('importe'));
        $p = DB::table('pagos')->where('folio', 'P-'.str_repeat('B', 22))->value('id');
        $cancelar = '/finanzas/pagos/'.$p.'/cancelar';
        $this->patchJson($cancelar, ['motivo_cancelacion' => 'Error de prueba'])->assertForbidden();
        $this->actingAs($this->admin)->patchJson($cancelar, ['motivo_cancelacion' => 'Error de prueba'])->assertRedirect();
        $this->patchJson($cancelar, ['motivo_cancelacion' => 'Repetición de prueba'])->assertUnprocessable();
        $this->assertEquals(500, DB::table('pagos')->where('cargo_id', $this->cargo)->where('estatus', 'Pagado')->sum('importe'));
        $this->assertDatabaseHas('pagos', ['id' => $p,'estatus' => 'Cancelado','cancelado_por' => $this->admin->id]);
        $this->assertDatabaseHas('bitacora_operaciones', ['accion' => 'pago.cancelado','registro_id' => $p]);
    }

    public function test_alumno_rechaza_curp_invalida_duplicada_y_nacimiento_futuro(): void
    {
        $this->actingAs($this->admin);
        $d = ['matricula' => 'TEST-C','nombres' => 'Persona Gamma','apellido_paterno' => 'Prueba','curp' => 'TEST140101HXXABC01','fecha_nacimiento' => '2014-01-01'];
        $this->postJson('/alumnos', array_replace($d, ['fecha_nacimiento' => null]))->assertUnprocessable()->assertJsonValidationErrors('fecha_nacimiento');
        $this->postJson('/alumnos', array_replace($d, ['curp' => 'ABC']))->assertUnprocessable()->assertJsonValidationErrors('curp');
        $this->postJson('/alumnos', array_replace($d, ['fecha_nacimiento' => '2027-01-01']))->assertUnprocessable()->assertJsonValidationErrors('fecha_nacimiento');
        $this->postJson('/alumnos', $d)->assertRedirect();
        $this->postJson('/alumnos', array_replace($d, ['matricula' => 'TEST-D']))->assertUnprocessable()->assertJsonValidationErrors('curp');
        $this->assertDatabaseCount('alumnos', 3);
        $this->patchJson('/alumnos/'.$this->a.'/baja', [])->assertUnprocessable()->assertJsonValidationErrors('estatus');
        $this->assertDatabaseHas('alumnos', ['id' => $this->a,'estatus' => 'Activo']);
    }

    public function test_inscripcion_no_duplica_ciclo_ni_excede_capacidad(): void
    {
        $this->actingAs($this->admin);
        $c = $this->crear('alumnos', ['matricula' => 'TEST-C','nombres' => 'Persona Gamma','apellido_paterno' => 'Prueba','estatus' => 'Activo']);
        $d = ['grupo_id' => $this->g,'fecha_inscripcion' => '2026-12-05'];
        $this->postJson('/inscripciones', $d + ['alumno_id' => $this->a])->assertUnprocessable()->assertJsonValidationErrors('alumno_id');
        $this->postJson('/inscripciones', $d + ['alumno_id' => $c])->assertUnprocessable()->assertJsonValidationErrors('grupo_id');
        $this->assertDatabaseCount('inscripciones', 2);
    }

    public function test_calificaciones_rango_periodo_grupo_y_duplicado(): void
    {
        $this->actingAs($this->admin);
        $d = ['inscripcion_id' => $this->i,'grupo_materia_id' => $this->gm,'periodo' => 'Bimestre 1','calificacion' => '8.50'];
        $this->postJson('/calificaciones', array_replace($d, ['calificacion' => '11']))->assertUnprocessable()->assertJsonValidationErrors('calificacion');
        $this->postJson('/calificaciones', array_replace($d, ['periodo' => 'Inventado']))->assertUnprocessable()->assertJsonValidationErrors('periodo');
        $this->postJson('/calificaciones', array_replace($d, ['grupo_materia_id' => $this->gmOtro]))->assertUnprocessable()->assertJsonValidationErrors('grupo_materia_id');
        $this->postJson('/calificaciones', $d)->assertRedirect();
        $this->postJson('/calificaciones', $d)->assertUnprocessable()->assertJsonValidationErrors('periodo');
        $this->assertDatabaseCount('calificaciones', 1);
    }

    public function test_docente_solo_califica_sus_asignaciones(): void
    {
        $this->actingAs($this->docente);
        $d = ['inscripcion_id' => $this->i,'periodo' => 'Bimestre 2','calificacion' => '9.00'];
        $this->postJson('/mi-docencia/'.$this->gmOtro, $d)->assertNotFound();
        $this->postJson('/mi-docencia/'.$this->gm, array_replace($d, ['inscripcion_id' => $this->j]))->assertNotFound();
        $this->postJson('/mi-docencia/'.$this->gm, $d)->assertRedirect();
        $this->assertDatabaseHas('calificaciones', ['inscripcion_id' => $this->i,'grupo_materia_id' => $this->gm,'periodo' => 'Bimestre 2']);
    }

    public function test_horario_rechaza_cruce_de_aula(): void
    {
        $this->actingAs($this->admin);
        $d = ['grupo_materia_id' => $this->gm,'dia' => 1,'inicio' => '08:00','fin' => '09:00','aula' => 'Aula prueba'];
        $this->postJson('/horarios', $d)->assertRedirect();
        $this->postJson('/horarios', array_replace($d, ['grupo_materia_id' => $this->gmOtro,'inicio' => '08:30','fin' => '09:30']))->assertUnprocessable()->assertJsonValidationErrors('inicio');
        $this->assertDatabaseCount('horarios', 1);
    }

    public function test_edicion_usuario_no_permite_cambiar_rol_ni_admin(): void
    {
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()]);
        $d = ['name' => 'Nuevo nombre','email' => $this->cajero->email];
        $url = '/usuarios/'.$this->cajero->id;
        $this->putJson($url, array_replace($d, ['rol' => 'administrador']))->assertUnprocessable()->assertJsonValidationErrors('rol');
        $this->putJson($url, array_replace($d, ['email' => $this->tutor->email]))->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->putJson('/usuarios/'.$this->admin->id, ['name' => 'Cambio','email' => $this->admin->email])->assertForbidden();
        $this->putJson($url, $d)->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $this->cajero->id,'rol' => 'cajero','name' => 'Nuevo nombre']);
    }

    public function test_busquedas_avanzadas_combinan_filtros_academicos(): void
    {
        $this->actingAs($this->admin);
        $this->crear('calificaciones', ['inscripcion_id' => $this->i,'grupo_materia_id' => $this->gm,'periodo' => 'Bimestre 1','calificacion' => '9.00']);
        $this->crear('calificaciones', ['inscripcion_id' => $this->j,'grupo_materia_id' => $this->gmOtro,'periodo' => 'Bimestre 1','calificacion' => '5.00']);
        $gm = DB::table('grupo_materias')->where('id', $this->gm)->first();
        $this->get('/calificaciones?'.http_build_query(['grupo_id' => $this->g,'materia_id' => $gm->materia_id,'docente_id' => $gm->docente_id,'minima' => 8,'maxima' => 10]))->assertOk()->assertViewHas('calificaciones', fn ($p) => $p->total() === 1 && (int)$p->first()->inscripcion_id === $this->i);
        $this->getJson('/calificaciones?minima=9&maxima=2')->assertUnprocessable()->assertJsonValidationErrors('maxima');
        $this->crear('grupo_docente', ['grupo_id' => $this->g,'docente_id' => $gm->docente_id,'tipo_asignacion' => 'Titular']);
        $this->get('/alumnos?'.http_build_query(['titular_id' => $gm->docente_id,'grado' => 3]))->assertOk()->assertViewHas('alumnos', fn ($p) => $p->total() === 1 && (int)$p->first()->id === $this->a);
    }

    public function test_busquedas_financieras_por_grupo_y_periodo(): void
    {
        $this->actingAs($this->cajero);
        $this->get('/finanzas?grado=3&grupo=A&mes=2026-12&buscar=Persona+Alfa')->assertOk()->assertViewHas('cargos', fn ($p) => $p->total() === 1 && (int)$p->first()->id === $this->cargo);
        $this->postJson('/finanzas/cargos/'.$this->cargo.'/pagar', $this->datosPago('100.00', 'Q'))->assertRedirect();
        $this->get('/finanzas/movimientos?grupo=A&mes=2026-12&metodo=Efectivo&desde=2026-12-05&hasta=2026-12-05')->assertOk()->assertViewHas('pagos', fn ($p) => $p->total() === 1 && (int)$p->first()->cargo_id === $this->cargo);
        $this->get('/finanzas/movimientos?grupo=B&mes=2026-12')->assertOk()->assertViewHas('pagos', fn ($p) => $p->total() === 0);
    }

    public function test_informes_individuales_restringen_roles_y_propiedad(): void
    {
        $this->actingAs($this->tutor)->get('/informes/'.$this->i.'/academico')->assertOk();
        $this->get('/informes/'.$this->j.'/academico')->assertNotFound();
        $this->get('/informes/'.$this->j.'/cuenta?pdf=1')->assertNotFound();
        $this->get('/informes')->assertRedirect(route('tutor.index').'#portal-calificaciones');
        $this->actingAs($this->alumno)->get('/informes/'.$this->j.'/materias')->assertNotFound();
        $this->actingAs($this->cajero)->get('/informes/'.$this->i.'/academico')->assertForbidden();
        $this->get('/informes/'.$this->i.'/cuenta')->assertOk();
        $this->actingAs($this->cuenta('secretaria'))->get('/informes/'.$this->i.'/cuenta')->assertForbidden();
        $this->get('/informes/'.$this->i.'/materias')->assertOk();
        $this->actingAs($this->docente)->get('/informes')->assertForbidden();
    }

    public function test_informes_calificaciones_y_pdf(): void
    {
        $this->crear('calificaciones', ['inscripcion_id' => $this->i,'grupo_materia_id' => $this->gm,'periodo' => 'Bimestre 1','calificacion' => '9.00']);
        $this->crear('calificaciones', ['inscripcion_id' => $this->j,'grupo_materia_id' => $this->gmOtro,'periodo' => 'Bimestre 1','calificacion' => '5.00']);
        $this->actingAs($this->admin)->get('/informes/'.$this->i.'/academico')->assertOk()->assertViewHas('notas', fn ($n) => $n->count() === 1 && (float)$n->first()->calificacion === 9.0);
        $r = $this->get('/informes/'.$this->i.'/academico?pdf=1');
        $r->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $r->getContent());
    }

    public function test_informes_adeudo_excluyen_pagos_cancelados(): void
    {
        $this->actingAs($this->cajero)->postJson('/finanzas/cargos/'.$this->cargo.'/pagar', $this->datosPago('2000.00', 'Z'))->assertRedirect();
        $this->get('/informes?tipo=cuenta&pendientes=1')->assertOk()->assertViewHas('registros', fn ($p) => $p->total() === 1 && (int)$p->first()->id === $this->j);
        $pago = DB::table('pagos')->where('cargo_id', $this->cargo)->first();
        $this->actingAs($this->admin)->patchJson('/finanzas/pagos/'.$pago->id.'/cancelar', ['motivo_cancelacion' => 'Corrección de prueba'])->assertRedirect();
        $this->get('/informes/'.$this->i.'/cuenta')->assertOk()->assertViewHas('cargos', fn ($c) => (float)$c->first()->saldo === 2000.0);
        $this->get('/informes?tipo=cuenta&pendientes=1')->assertOk()->assertViewHas('registros', fn ($p) => $p->total() === 2);
    }

    public function test_horario_semanal_separa_grupos_y_respeta_intervalos(): void
    {
        $this->actingAs($this->admin);
        $this->postJson('/horarios', ['grupo_materia_id' => $this->gm,'dia' => 1,'inicio' => '08:00','fin' => '10:00','aula' => 'Aula A'])->assertRedirect();
        $this->postJson('/horarios', ['grupo_materia_id' => $this->gm,'dia' => 2,'inicio' => '09:00','fin' => '10:00','aula' => 'Aula A'])->assertRedirect();
        $this->postJson('/horarios', ['grupo_materia_id' => $this->gmOtro,'dia' => 1,'inicio' => '08:00','fin' => '09:00','aula' => 'Aula B'])->assertRedirect();
        $this->get('/horarios?grupo_id='.$this->g)->assertOk()
            ->assertViewHas('horarios', fn ($h) => $h->count() === 2 && $h->every(fn ($c) => (int)$c->grupo_materia_id === $this->gm))
            ->assertViewHas('filas', fn ($f) => count($f) === 2 && $f[0]['celdas'][1]['span'] === 2 && !isset($f[1]['celdas'][1]))
            ->assertSee('Horario semanal')->assertDontSee('Aula B');
        $this->getJson('/horarios?grupo_id=999999')->assertUnprocessable()->assertJsonValidationErrors('grupo_id');
        $this->actingAs($this->tutor)->get('/horarios?grupo_id='.$this->g)->assertForbidden();
    }

    public function test_edicion_tutor_conserva_cuenta_y_vinculos(): void
    {
        $id = DB::table('tutores')->where('user_id', $this->tutor->id)->value('id');
        $d = ['nombres' => 'Tutor actualizado','apellido_paterno' => 'Prueba','telefono' => '8711234567','email' => 'contacto@example.test'];
        $this->actingAs($this->tutor)->putJson('/tutores/'.$id, $d)->assertForbidden();
        $this->actingAs($this->cuenta('secretaria'))->get('/tutores/'.$id.'/editar')->assertOk();
        $this->putJson('/tutores/'.$id, array_replace($d, ['telefono' => '123']))->assertUnprocessable()->assertJsonValidationErrors('telefono');
        $this->putJson('/tutores/'.$id, $d + ['user_id' => $this->alumno->id])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->putJson('/tutores/'.$id, $d + ['user_id' => null])->assertRedirect(route('escolar.tutores'));
        $this->assertDatabaseHas('tutores', ['id' => $id,'nombres' => 'Tutor actualizado','user_id' => $this->tutor->id]);
        $this->assertDatabaseHas('alumno_tutor', ['alumno_id' => $this->a,'tutor_id' => $id]);
        $this->assertDatabaseHas('bitacora_operaciones', ['accion' => 'tutor.actualizado','registro_id' => $id]);
    }

    public function test_correccion_nota_auditada_y_limitada(): void
    {
        $id = $this->crear('calificaciones', ['inscripcion_id' => $this->i,'grupo_materia_id' => $this->gm,'periodo' => 'Bimestre 1','calificacion' => '8.00']);
        $d = ['calificacion' => '9.25','motivo' => 'Corrección de captura'];
        $this->actingAs($this->docente)->putJson('/calificaciones/'.$id, $d)->assertForbidden();
        $this->actingAs($this->admin)->get('/calificaciones/'.$id.'/editar')->assertOk();
        $this->putJson('/calificaciones/'.$id, ['calificacion' => '9.25'])->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->putJson('/calificaciones/'.$id, array_replace($d, ['calificacion' => '11']))->assertUnprocessable()->assertJsonValidationErrors('calificacion');
        $this->putJson('/calificaciones/'.$id, $d + ['periodo' => 'Bimestre 2'])->assertUnprocessable()->assertJsonValidationErrors('periodo');
        $this->putJson('/calificaciones/'.$id, $d)->assertRedirect(route('calificaciones'));
        $this->assertDatabaseHas('calificaciones', ['id' => $id,'calificacion' => 9.25,'periodo' => 'Bimestre 1','inscripcion_id' => $this->i,'grupo_materia_id' => $this->gm]);
        $log = DB::table('bitacora_operaciones')->where('accion', 'calificacion.corregida')->where('registro_id', $id)->first();
        $this->assertNotNull($log);
        $detalle = json_decode($log->detalle, true);
        $this->assertEquals(8, (float)$detalle['anterior']);
        $this->assertEquals(9.25, (float)$detalle['nueva']);
        DB::table('inscripciones')->where('id', $this->i)->update(['estatus' => 'Finalizada']);
        $this->putJson('/calificaciones/'.$id, $d)->assertUnprocessable()->assertJsonValidationErrors('calificacion');
        $this->assertDatabaseHas('calificaciones', ['id' => $id,'calificacion' => 9.25]);
    }

    public function test_recuperacion_envia_enlace_sin_revelar_cuentas(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $this->alumno->email])->assertRedirect()->assertSessionHas('status');
        \Illuminate\Support\Facades\Notification::assertSentTo($this->alumno, \Illuminate\Auth\Notifications\ResetPassword::class);
        $this->post('/forgot-password', ['email' => 'no-existe@example.test'])->assertRedirect()->assertSessionHas('status', 'Si la cuenta está habilitada, recibirás instrucciones para recuperar tu acceso.');
        $u = $this->cuenta('alumno', true, false);
        $this->post('/forgot-password', ['email' => $u->email])->assertRedirect()->assertSessionHas('status');
        \Illuminate\Support\Facades\Notification::assertNotSentTo($u, \Illuminate\Auth\Notifications\ResetPassword::class);
    }

    public function test_recuperacion_token_unico_conserva_segundo_factor(): void
    {
        $u = $this->alumno;
        $secreto = $u->two_factor_secret;
        $confirmado = $u->two_factor_confirmed_at;
        $token = \Illuminate\Support\Facades\Password::broker()->createToken($u);
        $d = ['email' => $u->email,'token' => $token,'password' => 'NuevaClave2026!','password_confirmation' => 'NuevaClave2026!'];
        $this->get('/reset-password/'.$token.'?email='.urlencode($u->email))->assertOk();
        $this->postJson('/reset-password', array_replace($d, ['token' => 'incorrecto']))->assertUnprocessable();
        $this->post('/reset-password', $d)->assertRedirect(route('login'));
        $u->refresh();
        $this->assertTrue(Hash::check($d['password'], $u->password));
        $this->assertSame($secreto, $u->two_factor_secret);
        $this->assertEquals($confirmado, $u->two_factor_confirmed_at);
        $this->assertDatabaseHas('bitacora_operaciones', ['accion' => 'usuario.password_recuperado','registro_id' => $u->id]);
        $this->postJson('/reset-password', $d)->assertUnprocessable();
    }

    public function test_filtros_inscripciones_tutores_y_vinculos(): void
    {
        $this->actingAs($this->admin);
        $ciclo = DB::table('grupos')->where('id', $this->g)->value('ciclo_escolar_id');
        $this->get('/inscripciones?'.http_build_query(['buscar' => 'Persona Alfa Prueba','ciclo_id' => $ciclo,'grupo_id' => $this->g,'estatus' => 'Activa']))->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->total() === 1 && (int)$r->items()[0]->id === $this->i)
            ->assertSee('sa-confirmacion', false)->assertSee('data-confirm-state="true"', false)->assertDontSee('return confirm(', false);
        $this->get('/inscripciones?estatus=Baja')->assertOk()->assertViewHas('registros', fn ($r) => $r->total() === 0);
        $this->getJson('/inscripciones?grupo_id=999999')->assertUnprocessable()->assertJsonValidationErrors('grupo_id');
        $this->crear('tutores', ['nombres' => 'Tutor sin cuenta','apellido_paterno' => 'Prueba']);
        $this->get('/tutores?buscar=Tutor+Prueba&cuenta=con&hijos=con')->assertOk()->assertViewHas('registros', fn ($r) => $r->total() === 1 && (int)$r->items()[0]->total_alumnos === 1);
        $this->get('/tutores?cuenta=sin&hijos=sin')->assertOk()->assertViewHas('registros', fn ($r) => $r->total() === 1);
        $this->get('/vinculos?buscar=TEST-A&tutor=Tutor+Prueba&parentesco=Tutor+legal&principal=1')->assertOk()->assertViewHas('registros', fn ($r) => $r->total() === 1);
        $this->get('/vinculos?principal=0')->assertOk()->assertViewHas('registros', fn ($r) => $r->total() === 0);
        $this->actingAs($this->tutor)->get('/tutores?cuenta=con')->assertForbidden();
    }

    public function test_filtros_asignaciones_y_confirmaciones(): void
    {
        $d = DB::table('docentes')->where('user_id', $this->docente->id)->value('id');
        $this->crear('grupo_docente', ['grupo_id' => $this->g,'docente_id' => $d,'tipo_asignacion' => 'Titular']);
        $this->actingAs($this->admin)->get('/asignaciones-docentes?buscar=Docente&grupo_id='.$this->g.'&tipo_asignacion=Titular')->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->total() === 1);
        $this->get('/asignaciones-materias?grupo_id='.$this->g.'&buscar=TEST-M1')->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->total() === 1);
        $this->get('/usuarios')->assertOk()->assertSee('data-confirm', false)->assertDontSee('return confirm(', false);
        $this->get('/horarios')->assertOk()->assertSee('sa-confirmacion', false);
    }

    public function test_portales_muestran_horario_semanal_autorizado(): void
    {
        $this->crear('horarios', ['grupo_materia_id' => $this->gm,'dia' => 1,'inicio' => '08:00:00','fin' => '09:00:00','aula' => 'Aula Portal']);
        $this->actingAs($this->tutor)->get('/tutor')->assertOk()->assertSee('portal-horario', false)->assertSee('Aula Portal')->assertSee('Lunes');
        $this->actingAs($this->alumno)->get('/mi-expediente')->assertOk()->assertSee('Aula Portal');
        $this->actingAs($this->docente)->get('/mi-docencia')->assertOk()->assertSee('Aula Portal')->assertSee('Mi horario semanal');
    }

    public function test_navegacion_y_preferencias_visuales(): void
    {
        $this->actingAs($this->admin)->get('/')->assertOk()->assertSee('sa-menu-toggle', false)->assertSee('sa-texto', false)->assertSee(route('informes.index'), false);
    }

    public function test_rh_gestiona_solo_personal_docente(): void
    {
        $rh = $this->cuenta('rh');
        $this->actingAs($rh)->get('/')->assertOk()->assertSee(route('docentes'), false);
        $this->get('/docentes?estatus=Activo')->assertOk()->assertViewHas('registros', fn ($r) => $r->total() === 2);
        $this->post('/docentes', ['numero_empleado' => 'RH-001','nombres' => 'María','apellidos' => 'Personal','email' => 'personal@example.test','estatus' => 'Activo'])->assertRedirect(route('docentes'));
        $id = DB::table('docentes')->where('numero_empleado', 'RH-001')->value('id');
        $this->assertNotNull($id);
        $this->put('/docentes/'.$id, ['numero_empleado' => 'RH-001','nombres' => 'María','apellidos' => 'Personal','email' => 'personal@example.test','estatus' => 'Inactivo'])->assertRedirect(route('docentes'));
        $this->get('/docentes?estatus=Inactivo')->assertOk()->assertViewHas('registros', fn ($r) => $r->total() === 1);
        $asignado = DB::table('docentes')->where('user_id', $this->docente->id)->first();
        $this->putJson('/docentes/'.$asignado->id, ['numero_empleado' => $asignado->numero_empleado,'nombres' => $asignado->nombres,'apellidos' => $asignado->apellidos,'estatus' => 'Inactivo'])->assertUnprocessable()->assertJsonValidationErrors('estatus');
        foreach (['/alumnos','/finanzas','/usuarios','/calificaciones','/materias','/cuentas-escolares','/informes','/reportes'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/materias', ['clave' => 'RH-NO','nombre' => 'No permitido'])->assertForbidden();
    }

    public function test_alumno_tutor_y_cajero_tienen_navegacion_especifica(): void
    {
        $c = $this->crear('alumnos', ['matricula' => 'TEST-C','nombres' => 'Compañera Visible','apellido_paterno' => 'Prueba','estatus' => 'Activo']);
        $this->crear('inscripciones', ['alumno_id' => $c,'grupo_id' => $this->g,'fecha_inscripcion' => '2026-09-01','estatus' => 'Activa']);
        $this->actingAs($this->alumno)->get('/informes?tipo=materias')->assertRedirect(route('seguimiento.alumno').'#portal-materias');
        $this->get('/mi-expediente')->assertOk()->assertDontSee('Buscar alumno')->assertSee('Compañera Visible')->assertDontSee('Persona Beta')->assertViewHas('companeros', fn ($r) => $r->count() === 1 && !isset($r->first()->matricula));
        $this->get('/mi-expediente?inscripcion='.$this->j)->assertNotFound();
        $this->get('/informes/'.$this->i.'/academico')->assertOk()->assertSee('Volver al expediente');
        $this->actingAs($this->tutor)->get('/tutor')->assertOk()->assertDontSee('Compañera Visible')->assertDontSee('Buscar alumno');
        $this->get('/informes?tipo=cuenta')->assertRedirect(route('tutor.index').'#portal-finanzas');
        $this->actingAs($this->cajero)->get('/informes?tipo=cuenta')->assertOk()->assertSee('Estados de cuenta')->assertSee('Ver cuenta')->assertSee('so-action-cell', false)->assertDontSee('Materias asignadas');
        $this->get('/informes?tipo=academico')->assertForbidden();
    }

    public function test_capacidad_de_grupo_limite_y_valor_por_defecto(): void
    {
        $this->actingAs($this->admin);
        $ciclo = DB::table('grupos')->where('id', $this->g)->value('ciclo_escolar_id');
        $d = ['ciclo_escolar_id' => $ciclo,'grado' => 5,'nombre_grupo' => 'Z'];
        foreach ([0,46,100,1.5,-1] as $capacidad) {
            $this->postJson('/grupos', $d + ['capacidad' => $capacidad])->assertUnprocessable()->assertJsonValidationErrors('capacidad');
        }
        $this->postJson('/grupos', $d)->assertRedirect(route('grupos'));
        $g = DB::table('grupos')->where('nombre_grupo', 'Z')->first();
        $this->assertSame(45, (int)$g->capacidad);
        $this->putJson('/grupos/'.$g->id, $d + ['capacidad' => 46])->assertUnprocessable()->assertJsonValidationErrors('capacidad');
        $this->putJson('/grupos/'.$g->id, $d + ['capacidad' => 45])->assertRedirect(route('grupos'));
        $this->get('/grupos')->assertOk()->assertSee('max="45"', false);
    }

    public function test_ciclos_nuevos_y_edicion_historica(): void
    {
        $this->actingAs($this->admin);
        $d = ['nombre' => 'Ciclo nuevo','fecha_inicio' => '2026-12-05','fecha_fin' => '2027-07-31','activo' => 1];
        $this->postJson('/ciclos', array_replace($d, ['fecha_inicio' => '2026-12-04']))->assertUnprocessable()->assertJsonValidationErrors('fecha_inicio');
        $this->postJson('/ciclos', array_replace($d, ['fecha_fin' => '2026-12-04']))->assertUnprocessable()->assertJsonValidationErrors('fecha_fin');
        $this->postJson('/ciclos', array_replace($d, ['fecha_fin' => '2026-12-05']))->assertUnprocessable()->assertJsonValidationErrors('fecha_fin');
        $this->postJson('/ciclos', $d)->assertRedirect(route('ciclos'));
        $ciclo = DB::table('grupos')->where('id', $this->g)->value('ciclo_escolar_id');
        $vigente = ['nombre' => '2026-2027','fecha_inicio' => '2026-08-01','fecha_fin' => '2027-07-31','activo' => 1];
        $this->putJson('/ciclos/'.$ciclo, $vigente)->assertRedirect(route('ciclos'));
        $this->putJson('/ciclos/'.$ciclo, array_replace($vigente, ['fecha_inicio' => '2026-08-02']))->assertUnprocessable()->assertJsonValidationErrors('fecha_inicio');
        $this->putJson('/ciclos/'.$ciclo, array_replace($vigente, ['fecha_inicio' => '2026-12-06']))->assertUnprocessable()->assertJsonValidationErrors('fecha_inicio');
        $h = $this->crear('ciclos_escolares', ['nombre' => 'Histórico','fecha_inicio' => '2025-08-01','fecha_fin' => '2026-07-31','activo' => true]);
        $historico = ['nombre' => 'Histórico','fecha_inicio' => '2025-08-01','fecha_fin' => '2026-07-31','activo' => 1];
        $this->putJson('/ciclos/'.$h, $historico)->assertUnprocessable()->assertJsonValidationErrors('activo');
        $this->putJson('/ciclos/'.$h, array_replace($historico, ['activo' => 0]))->assertRedirect(route('ciclos'));
        $this->assertDatabaseHas('ciclos_escolares', ['id' => $h,'fecha_inicio' => '2025-08-01','fecha_fin' => '2026-07-31','activo' => false]);
    }

    public function test_capacidad_legacy_no_permite_inscripcion_46(): void
    {
        $this->actingAs($this->admin);
        // Null from older versions must never mean unlimited.
        DB::table('grupos')->where('id', $this->g)->update(['capacidad' => null]);
        for ($n = 2;$n <= 44;$n++) {
            $a = $this->crear('alumnos', ['matricula' => 'LIM-'.$n,'nombres' => 'Alumno '.$n,'apellido_paterno' => 'Prueba','estatus' => 'Activo']);
            $this->crear('inscripciones', ['alumno_id' => $a,'grupo_id' => $this->g,'fecha_inscripcion' => '2026-09-01','estatus' => 'Activa']);
        }
        $a45 = $this->crear('alumnos', ['matricula' => 'LIM-45','nombres' => 'Alumno 45','apellido_paterno' => 'Prueba','estatus' => 'Activo']);
        $a46 = $this->crear('alumnos', ['matricula' => 'LIM-46','nombres' => 'Alumno 46','apellido_paterno' => 'Prueba','estatus' => 'Activo']);
        $d = ['grupo_id' => $this->g,'fecha_inscripcion' => '2026-12-05'];
        $this->postJson('/inscripciones', $d + ['alumno_id' => $a45])->assertRedirect(route('escolar.inscripciones'));
        $this->postJson('/inscripciones', $d + ['alumno_id' => $a46])->assertUnprocessable()->assertJsonValidationErrors('grupo_id');
        DB::table('grupos')->where('id', $this->g)->update(['capacidad' => 100]);
        $this->postJson('/inscripciones', $d + ['alumno_id' => $a46])->assertUnprocessable()->assertJsonValidationErrors('grupo_id');
        $g = DB::table('grupos')->where('id', $this->g)->first();
        $this->putJson('/grupos/'.$this->g, ['ciclo_escolar_id' => $g->ciclo_escolar_id,'grado' => $g->grado,'nombre_grupo' => $g->nombre_grupo,'capacidad' => 44])->assertUnprocessable()->assertJsonValidationErrors('capacidad');
        $this->assertSame(45, DB::table('inscripciones')->where('grupo_id', $this->g)->where('estatus', 'Activa')->count());
    }

    public function test_ciclo_vencido_bloquea_nuevas_operaciones_no_historial(): void
    {
        $this->actingAs($this->admin);
        $ciclo = DB::table('grupos')->where('id', $this->g)->value('ciclo_escolar_id');
        DB::table('ciclos_escolares')->where('id', $ciclo)->update(['fecha_fin' => '2026-12-04']);
        $a = $this->crear('alumnos', ['matricula' => 'EXP-A','nombres' => 'Expirado','apellido_paterno' => 'Prueba','estatus' => 'Activo']);
        $this->postJson('/grupos', ['ciclo_escolar_id' => $ciclo,'grado' => 5,'nombre_grupo' => 'X','capacidad' => 30])->assertUnprocessable()->assertJsonValidationErrors('ciclo_escolar_id');
        $this->postJson('/inscripciones', ['grupo_id' => $this->g,'alumno_id' => $a,'fecha_inscripcion' => '2026-12-05'])->assertUnprocessable()->assertJsonValidationErrors('grupo_id');
        $this->postJson('/calificaciones', ['inscripcion_id' => $this->i,'grupo_materia_id' => $this->gm,'periodo' => 'Bimestre 1','calificacion' => '8.50'])->assertUnprocessable()->assertJsonValidationErrors('inscripcion_id');
        $this->postJson('/horarios', ['grupo_materia_id' => $this->gm,'dia' => 1,'inicio' => '08:00','fin' => '09:00','aula' => 'Aula'])->assertUnprocessable()->assertJsonValidationErrors('grupo_materia_id');
        $this->postJson('/finanzas/cargos', $this->datosCargo(['periodo' => '2026-12']))->assertUnprocessable()->assertJsonValidationErrors('inscripcion_id');
        $this->get('/informes/'.$this->i.'/academico')->assertOk();
        $this->get('/horarios?grupo_id='.$this->g)->assertOk()->assertSee('Ciclo histórico');
        $this->actingAs($this->cajero)->postJson('/finanzas/cargos/'.$this->cargo.'/pagar', $this->datosPago('100.00', 'Q'))->assertRedirect();
    }

    public function test_selectores_escolares_muestran_nombre_completo_y_grupo(): void
    {
        DB::table('alumnos')->where('id', $this->a)->update(['apellido_materno' => 'Segundo']);
        $this->actingAs($this->admin)->get('/vinculos')->assertOk()->assertSee('Persona Alfa Prueba Segundo')->assertSee('sa-select-search', false);
        $this->get('/calificaciones')->assertOk()->assertSee('data-sa-grupo-origen', false)->assertSee('data-grupo="'.$this->g.'"', false);
        $this->get('/finanzas')->assertOk()->assertSee('Persona Alfa Prueba Segundo');
    }

    public function test_horarios_entre_ciclos_y_cambios_de_fecha(): void
    {
        $this->actingAs($this->admin);
        $gm = DB::table('grupo_materias')->where('id', $this->gm)->first();
        $f = $this->crear('ciclos_escolares', ['nombre' => '2027-2028','fecha_inicio' => '2027-08-01','fecha_fin' => '2028-07-31','activo' => true]);
        $gf = $this->crear('grupos', ['ciclo_escolar_id' => $f,'grado' => 4,'nombre_grupo' => 'F','capacidad' => 30]);
        $mf = $this->crear('grupo_materias', ['grupo_id' => $gf,'materia_id' => $gm->materia_id,'docente_id' => $gm->docente_id]);
        $d = ['grupo_materia_id' => $this->gm,'dia' => 1,'inicio' => '08:00','fin' => '09:00','aula' => 'Aula compartida'];
        $this->postJson('/horarios', $d)->assertRedirect();
        $this->postJson('/horarios', array_replace($d, ['grupo_materia_id' => $this->gmOtro,'aula' => 'AULA COMPARTIDA']))->assertUnprocessable()->assertJsonValidationErrors('inicio');
        // El mismo docente puede impartir en una semana equivalente de un ciclo que aún no coincide.
        $this->postJson('/horarios',array_replace($d,['grupo_materia_id' => $mf]))->assertRedirect();
        $this->putJson('/ciclos/'.$f,['nombre' => '2027-2028','fecha_inicio' => '2027-07-31','fecha_fin' => '2028-07-31','activo' => 1])->assertUnprocessable()->assertJsonValidationErrors('fecha_fin');
        $this->assertDatabaseHas('ciclos_escolares',['id' => $f,'fecha_inicio' => '2027-08-01']);
        $this->assertDatabaseCount('horarios',2);
    }

    public function test_pantallas_principales_renderizan(): void
    {
        $this->actingAs($this->admin);
        foreach (['/','/alumnos','/alumnos/nuevo','/alumnos/'.$this->a.'/expediente','/alumnos/'.$this->a.'/editar','/ciclos','/grupos','/docentes','/materias','/usuarios','/tutores','/vinculos','/inscripciones','/asignaciones-docentes','/asignaciones-materias','/horarios','/cuentas-escolares','/calificaciones','/pagos','/finanzas','/finanzas/conceptos','/finanzas/cargos/'.$this->cargo,'/reportes','/configuracion','/bitacora'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($this->tutor)->get('/tutor')->assertOk();
        $this->actingAs($this->alumno)->get('/mi-expediente')->assertOk();
        $this->actingAs($this->docente)->get('/mi-docencia')->assertOk();
    }
}
