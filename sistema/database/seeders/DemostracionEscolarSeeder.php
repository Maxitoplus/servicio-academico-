<?php

namespace Database\Seeders;

use App\Services\Bitacora;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemostracionEscolarSeeder extends Seeder
{
    public function run(): void
    {
        // Prohibido en producción, servidores remotos y bases distintas a la práctica local.
        $cfg = DB::connection()->getConfig();
        if (!app()->environment('local') || !in_array($cfg['driver'] ?? null, ['mysql','mariadb'], true) || !in_array($cfg['host'] ?? null, ['127.0.0.1','localhost','::1'], true) || ($cfg['database'] ?? null) !== 'laravel') {
            throw new RuntimeException('Datos ficticios permitidos únicamente en la base laravel local de desarrollo.');
        }
        $hoy = now('America/Monterrey')->startOfDay();
        $credenciales = [];
        $insertado = DB::transaction(function () use ($hoy, &$credenciales) {
            $credenciales = [];
            $admin = DB::table('users')->where('rol', 'administrador')->where('activo', true)->orderBy('id')->lockForUpdate()->first();
            $cajero = DB::table('users')->where('rol', 'cajero')->where('activo', true)->orderBy('id')->first();
            if (!$admin || !$cajero) {
                throw new RuntimeException('Se requiere administrador y cajero activos de prueba.');
            }
            if (DB::table('bitacora_operaciones')->where('accion', 'demo8b.cargada')->exists()) {
                return false;
            }
            if (DB::table('alumnos')->where('matricula', 'like', 'DEMO8B-%')->exists() || DB::table('users')->where('email', 'like', 'demo8b.%@escuela.test')->exists()) {
                throw new RuntimeException('Ya existen datos con el prefijo DEMO8B sin marca de carga. No se sobrescribirán.');
            }
            $ciclo = DB::table('ciclos_escolares')->where('activo', true)->whereDate('fecha_inicio', '<=', $hoy->toDateString())->whereDate('fecha_fin', '>=', $hoy->toDateString())->orderByDesc('fecha_inicio')->lockForUpdate()->first();
            if (!$ciclo) {
                throw new RuntimeException('Activa un ciclo escolar que incluya la fecha actual antes de cargar la demostración.');
            }
            $ts = ['created_at' => now(),'updated_at' => now()];
            $crear = fn (string $tabla, array $d) => DB::table($tabla)->insertGetId($d + $ts);
            $cuenta = function (string $rol, string $nombre) use ($crear, &$credenciales) {
                $email = 'demo8b.'.$rol.'@escuela.test';
                $clave = Str::random(24).'!Aa1';
                $id = $crear('users', ['name' => $nombre,'email' => $email,'password' => Hash::make($clave),'rol' => $rol,'activo' => true]);
                $credenciales[] = [$email,$clave];
                return $id;
            };
            $nombres = ['Valeria','Mateo','Camila','Daniel','Renata','Santiago','Lucía','Emiliano','Mariana','Diego','Elena','Sebastián'];
            $apellidos = ['Ríos','Salas','Vega','Paredes','Mora','Luna'];
            $segundos = ['Soto','Navarro','León','Cruz','Torres','Silva'];
            $grupos = [];
            foreach ([3,4] as $g) {
                $grupos[] = $crear('grupos', ['ciclo_escolar_id' => $ciclo->id,'grado' => $g,'nombre_grupo' => 'DEMO8B','capacidad' => 30]);
            }
            $docentes = [];
            $materias = [];
            foreach ([['Clara','Vega Ríos','Matemáticas'],['Javier','Mora Salas','Español'],['Elisa','Luna Cruz','Ciencias']] as $j => $x) {
                $docentes[] = $crear('docentes', ['numero_empleado' => 'DEMO8B-D'.($j + 1),'nombres' => $x[0],'apellidos' => $x[1],'email' => 'demo8b.d'.($j + 1).'@escuela.test','estatus' => 'Activo','user_id' => $j === 0 ? $cuenta('docente', $x[0].' '.$x[1].' (demo)') : null]);
                $materias[] = $crear('materias', ['clave' => 'DEMO8B-M'.($j + 1),'nombre' => $x[2].' (demo 8B)','descripcion' => 'Datos ficticios de demostración','activa' => true]);
            }
            $asignaciones = [];
            foreach ($grupos as $k => $g) {
                $crear('grupo_docente', ['grupo_id' => $g,'docente_id' => $docentes[$k],'tipo_asignacion' => 'Titular']);
                foreach ($materias as $j => $m) {
                    $gm = $crear('grupo_materias', ['grupo_id' => $g,'materia_id' => $m,'docente_id' => $docentes[$j]]);
                    $asignaciones[$k][] = $gm;
                    // Mismo docente en ambos grupos, con franjas que no se cruzan.
                    $hora = 8 + $j + 3 * $k;
                    foreach ([1,3] as $dia) {
                        $crear('horarios', ['grupo_materia_id' => $gm,'dia' => $dia,'inicio' => sprintf('%02d:00:00', $hora),'fin' => sprintf('%02d:00:00', $hora + 1),'aula' => 'DEMO8B-'.($k + 1)]);
                    }
                }
            }
            $tutores = [];
            foreach (['Patricia','Roberto','Adriana','Miguel','Laura','Andrés'] as $j => $nombre) {
                $tutores[] = $crear('tutores', ['nombres' => $nombre,'apellido_paterno' => $apellidos[$j],'apellido_materno' => $segundos[$j],'email' => 'demo8b.t'.($j + 1).'@escuela.test','user_id' => $j === 0 ? $cuenta('tutor', $nombre.' '.$apellidos[$j].' (demo)') : null]);
            }
            $conceptos = [];
            foreach (['Colegiatura demo 8B' => '1800.00','Material escolar demo 8B' => '450.00'] as $nombre => $importe) {
                $conceptos[] = [$crear('conceptos_pago', ['nombre' => $nombre,'importe' => $importe,'activo' => true]),$nombre,$importe];
            }
            $periodo = $hoy->format('Y-m');
            $inscrito = max($ciclo->fecha_inicio, $hoy->copy()->subDays(60)->toDateString());
            for ($n = 0;$n < 12;$n++) {
                $j = intdiv($n, 2);
                $k = intdiv($n, 6);
                $numero = sprintf('%02d', $n + 1);
                // No se inventan CURP oficiales ni documentos de menores.
                $a = $crear('alumnos', ['matricula' => 'DEMO8B-'.$numero,'nombres' => $nombres[$n],'apellido_paterno' => $apellidos[$j],'apellido_materno' => $segundos[$j],'fecha_nacimiento' => $hoy->copy()->subYears(8 + $k)->subMonths($n % 6)->toDateString(),'estatus' => 'Activo','user_id' => $n === 0 ? $cuenta('alumno', $nombres[$n].' '.$apellidos[$j].' (demo)') : null]);
                $crear('alumno_tutor', ['alumno_id' => $a,'tutor_id' => $tutores[$j],'parentesco' => 'Tutor legal','es_principal' => true]);
                $i = $crear('inscripciones', ['alumno_id' => $a,'grupo_id' => $grupos[$k],'fecha_inscripcion' => $inscrito,'estatus' => 'Activa']);
                foreach ($asignaciones[$k] as $m => $gm) {
                    foreach ([1,2] as $b) {
                        $crear('calificaciones', ['inscripcion_id' => $i,'grupo_materia_id' => $gm,'periodo' => 'Bimestre '.$b,'calificacion' => number_format(6.5 + (($n + $m + $b) % 8) * 0.5, 2, '.', ''),'observaciones' => 'Evaluación ficticia de demostración']);
                    }
                }
                foreach ($conceptos as $t => [$concepto,$nombre,$importe]) {
                    $escenario = $n % 4;
                    $vence = $hoy->copy()->addDays($t === 1 ? 7 : ($escenario === 0 ? -3 : ($escenario === 3 ? -1 : 5)));
                    // Los vencidos son datos históricos simulados, no altas nuevas del formulario.
                    $c = $crear('cargos_escolares', ['inscripcion_id' => $i,'concepto_pago_id' => $concepto,'concepto' => $nombre,'periodo' => $periodo,'referencia' => 'DEMO8B-C'.$numero.'-'.($t + 1),'importe' => $importe,'vence' => $vence->toDateString(),'creado_por' => $admin->id,'created_at' => $hoy->copy()->subDays(7)->setTimezone(config('app.timezone'))->toDateTimeString()]);
                    if ($t === 0 && $escenario === 0) {
                        continue;
                    }
                    $cancelado = $t === 0 && $escenario === 3;
                    $monto = $t === 1 ? $importe : ($escenario === 1 ? '600.00' : $importe);
                    $crear('pagos', ['cargo_id' => $c,'inscripcion_id' => $i,'folio' => 'DEMO8B-P'.$numero.'-'.($t + 1),'concepto' => $nombre,'periodo' => $periodo,'importe' => $monto,'fecha_pago' => now(),'metodo_pago' => ['Efectivo','Transferencia','Tarjeta'][$n % 3],'estatus' => $cancelado ? 'Cancelado' : 'Pagado','registrado_por' => $cajero->id,'motivo_cancelacion' => $cancelado ? 'Cancelación ficticia de demostración' : null,'cancelado_por' => $cancelado ? $admin->id : null,'cancelado_at' => $cancelado ? now() : null]);
                }
            }
            Bitacora::registrar('demo8b.cargada', 'demostracion', null, ['alumnos' => 12,'cargos' => 24,'pagos' => 21,'calificaciones' => 72,'nota' => 'Datos sintéticos; no son operaciones reales.']);
            return true;
        }, 3);
        if (!$insertado) {
            $this->command?->info('La demostración ya fue cargada. No se duplicaron ni modificaron datos.');
            return;
        }
        $this->command?->info('Demostración: 12 alumnos, 6 tutores, 3 docentes, 2 grupos, 3 materias, 12 horarios, 72 notas, 24 cargos, 21 movimientos.');
        $this->command?->warn('Cuentas nuevas de demostración. Guarda estas claves de uso local; no se vuelven a mostrar. El 2FA sigue siendo obligatorio.');
        $this->command?->table(['Correo','Contraseña temporal de demostración'],$credenciales);
    }
}
