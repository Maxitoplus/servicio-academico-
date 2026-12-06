<?php

namespace Database\Seeders;

use App\Services\Bitacora;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class PoblacionEscolarSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = DB::connection()->getConfig();
        if (!app()->environment('local') || !in_array($cfg['driver'] ?? null, ['mysql','mariadb'], true) || !in_array($cfg['host'] ?? null, ['127.0.0.1','localhost','::1'], true) || ($cfg['database'] ?? null) !== 'laravel') {
            throw new RuntimeException('Solo se permite la población ficticia en la base laravel local.');
        }
        $credenciales = [];
        $hecho = DB::transaction(function () use (&$credenciales) {
            $credenciales = [];
            $admin = DB::table('users')->where('rol', 'administrador')->where('activo', true)->orderBy('id')->lockForUpdate()->first();
            if (!$admin) {
                throw new RuntimeException('Falta administrador activo.');
            }
            if (DB::table('bitacora_operaciones')->where('accion', 'poblacion10d.cargada')->exists()) {
                return false;
            }
            if (!DB::table('bitacora_operaciones')->where('accion', 'demo8b.cargada')->exists()) {
                throw new RuntimeException('Primero debe existir la carga original del bloque 8B.');
            }
            $ts = ['created_at' => now(),'updated_at' => now()];
            $crear = fn ($tabla, $d) => DB::table($tabla)->insertGetId($d + $ts);
            $actualizar = fn ($tabla, $id, $d) => DB::table($tabla)->where('id', $id)->update($d + ['updated_at' => now()]);
            $obtener = function ($tabla, $col, $valor) {
                $r = DB::table($tabla)->where($col, $valor)->lockForUpdate()->first();
                if (!$r) {
                    throw new RuntimeException('No coincide la carga original: '.$tabla.' '.$valor);
                }
                return $r;
            };
            $cuenta = function ($id, $rol, $nombre, $email) use ($crear, $actualizar, &$credenciales) {
                if ($id) {
                    $u = DB::table('users')->where('id', $id)->lockForUpdate()->first();
                    if (!$u || $u->rol !== $rol || !str_starts_with($u->email, 'demo8b.')) {
                        throw new RuntimeException('Cuenta previamente modificada; no se sobrescribirá.');
                    }
                    $actualizar('users', $id, ['name' => $nombre,'email' => $email,'email_verified_at' => null]);
                    // Invalidar enlaces emitidos al correo anterior, conservar contraseña y 2FA.
                    DB::table('password_reset_tokens')->where('email', $u->email)->delete();
                    $credenciales[] = [$email,'Conserva la contraseña anterior'];
                    return $id;
                }
                $clave = Str::random(22).'Aa1!';
                $id = $crear('users', ['name' => $nombre,'email' => $email,'password' => Hash::make($clave),'rol' => $rol,'activo' => true]);
                $credenciales[] = [$email,$clave];
                return $id;
            };
            // Solo registros de la carga 8B, identificados por sus claves reservadas.
            $grupos = [];
            for ($n = 1;$n <= 12;$n++) {
                $a = $obtener('alumnos', 'matricula', 'DEMO8B-'.sprintf('%02d', $n));
                $i = DB::table('inscripciones as i')->join('grupos as g', 'g.id', '=', 'i.grupo_id')->where('i.alumno_id', $a->id)->where('g.nombre_grupo', 'DEMO8B')->where('i.estatus', 'Activa')->select('i.*', 'g.grado', 'g.ciclo_escolar_id')->first();
                if (!$i || $a->estatus !== 'Activo') {
                    throw new RuntimeException('La inscripción original ya no coincide.');
                }
                $grupos[$i->grupo_id] = $i;
            }
            if (count($grupos) !== 2) {
                throw new RuntimeException('Se esperaban dos grupos originales.');
            }
            $aulas = [];
            foreach ($grupos as $g => $i) {
                $letra = null;
                foreach (range('C', 'Z') as $c) {
                    if (!DB::table('grupos')->where('ciclo_escolar_id', $i->ciclo_escolar_id)->where('grado', $i->grado)->where('nombre_grupo', $c)->exists()) {
                        $letra = $c;
                        break;
                    }
                }
                if (!$letra) {
                    throw new RuntimeException('Sin nombre de grupo disponible.');
                }
                $actualizar('grupos', $g, ['nombre_grupo' => $letra]);
                $aulas[$g] = 'A-'.$i->grado.'0'.(ord($letra) - 64);
            }
            $docentes = [];
            $materias = [];
            foreach ([['Clara Vega Ríos','clara.vega','Matemáticas III y IV','MAT-34','Pensamiento numérico y resolución de problemas'],['Javier Mora Salas','javier.mora','Lengua y comunicación','LEN-34','Lectura, escritura y expresión oral'],['Elisa Luna Cruz','elisa.luna','Ciencias naturales','CNA-34','Exploración del entorno y ciencias']] as $j => $d) {
                $doc = $obtener('docentes', 'numero_empleado', 'DEMO8B-D'.($j + 1));
                $mail = $d[1].'@colegio.test';
                $u = $cuenta($doc->user_id, 'docente', $d[0], $mail);
                $actualizar('docentes', $doc->id, ['numero_empleado' => 'EMP-26'.sprintf('%03d', $j + 1),'email' => $mail,'user_id' => $u]);
                $m = $obtener('materias', 'clave', 'DEMO8B-M'.($j + 1));
                $nombre = $d[2];
                if (DB::table('materias')->where('nombre', $nombre)->where('id', '<>', $m->id)->exists()) {
                    $nombre .= ' (primaria)';
                }
                $actualizar('materias', $m->id, ['clave' => $d[3],'nombre' => $nombre,'descripcion' => $d[4]]);
                $docentes[] = $doc->id;
                $materias[] = $m->id;
            }
            // Conservar las clases existentes y completar los días que faltan.
            $totalHorarios = 0;
            foreach ($grupos as $g => $i) {
                $asignaciones = DB::table('grupo_materias')->where('grupo_id', $g)->whereIn('materia_id', $materias)->lockForUpdate()->get()->keyBy('materia_id');
                if ($asignaciones->count() !== count($materias)) {
                    throw new RuntimeException('Falta una asignación original de materia en el grupo '.$g.'.');
                }
                // Reservar un aula que no esté utilizada por otro grupo del ciclo.
                $base = $aulas[$g];
                for ($sufijo = 0;$sufijo < 100;$sufijo++) {
                    $aula = $base.($sufijo ? '-'.$sufijo : '');
                    $ocupada = DB::table('horarios as h')->join('grupo_materias as gm', 'gm.id', '=', 'h.grupo_materia_id')->join('grupos as gr', 'gr.id', '=', 'gm.grupo_id')->where('gr.ciclo_escolar_id', $i->ciclo_escolar_id)->where('gm.grupo_id', '<>', $g)->where('h.aula', $aula)->exists();
                    if (!$ocupada) {
                        break;
                    }
                }
                if ($ocupada) {
                    throw new RuntimeException('No hay aula disponible para el grupo '.$g.'.');
                }
                $aulas[$g] = $aula;
                foreach ($materias as $j => $materia) {
                    $gm = $asignaciones[$materia];
                    if (!$gm->docente_id) {
                        throw new RuntimeException('Materia sin docente asignado: '.$gm->id.'.');
                    }
                    $existentes = DB::table('horarios')->where('grupo_materia_id', $gm->id)->orderBy('dia')->orderBy('inicio')->lockForUpdate()->get();
                    foreach ($existentes as $h) {
                        if (in_array($h->aula, ['DEMO8B-1','DEMO8B-2'], true)) {
                            $actualizar('horarios', $h->id, ['aula' => $aula]);
                        }
                    }
                    $modelo = $existentes->first();
                    $aMinutos = static function ($hora) {
                        $p = explode(':', $hora);
                        return (int)$p[0] * 60 + (int)$p[1] + ((int)($p[2] ?? 0)) / 60;
                    };
                    $formato = static function ($minutos) {
                        $segundos = (int)round($minutos * 60);
                        return sprintf('%02d:%02d:%02d', intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60);
                    };
                    $preferida = $modelo ? $aMinutos($modelo->inicio) : (8 + $j + 3 * max(0, min(1, $i->grado - 3))) * 60;
                    $duracion = $modelo ? $aMinutos($modelo->fin) - $aMinutos($modelo->inicio) : 60;
                    if ($duracion <= 0 || $duracion > 600) {
                        throw new RuntimeException('Duración de clase inválida en materia '.$gm->id.'.');
                    }
                    $opciones = array_unique(array_merge([$preferida], range(480, 1080, 30)), SORT_NUMERIC);
                    foreach (range(1, 5) as $dia) {
                        if ($existentes->contains(fn ($h) => (int)$h->dia === $dia)) {
                            continue;
                        }
                        $asignado = false;
                        foreach ($opciones as $min) {
                            if ($min < 420 || $min + $duracion > 1140) {
                                continue;
                            }
                            $inicio = $formato($min);
                            $fin = $formato($min + $duracion);
                            $cruce = DB::table('horarios as h')->join('grupo_materias as gm', 'gm.id', '=', 'h.grupo_materia_id')->join('grupos as gr', 'gr.id', '=', 'gm.grupo_id')->where('gr.ciclo_escolar_id', $i->ciclo_escolar_id)->where('h.dia', $dia)->where('h.inicio', '<', $fin)->where('h.fin', '>', $inicio)->where(function ($q) use ($g, $gm, $aula) {
                                $q->where('gm.grupo_id', $g)->orWhere('gm.docente_id', $gm->docente_id)->orWhere('h.aula', $aula);
                            })->exists();
                            if ($cruce) {
                                continue;
                            }
                            $crear('horarios', ['grupo_materia_id' => $gm->id,'dia' => $dia,'inicio' => $inicio,'fin' => $fin,'aula' => $aula]);
                            $asignado = true;
                            break;
                        }
                        if (!$asignado) {
                            throw new RuntimeException('No hay franja libre: grupo '.$g.', materia '.$materia.', día '.$dia.'.');
                        }
                    }
                    $totalHorarios += DB::table('horarios')->where('grupo_materia_id', $gm->id)->whereIn('dia', range(1, 5))->count();
                }
            }
            // Seis familias, dos menores por familia. Surnames match their parents.
            $familias = [['Patricia Ríos Soto','Óscar','Méndez','Herrera',true],['Roberto Salas Navarro','Gabriela','Campos','Vidal',false],['Adriana Vega León','Fernando','Castillo','Reyes',true],['Miguel Paredes Cruz','Verónica','Ortiz','Mejía',false],['Laura Mora Torres','Ricardo','Santos','Ávila',true],['Andrés Luna Silva','Mónica','Fuentes','Núñez',false]];
            foreach ($familias as $j => $f) {
                $t = $obtener('tutores', 'email', 'demo8b.t'.($j + 1).'@escuela.test');
                $mail = 'familia'.($j + 1).'.'.($f[4] ? 'madre' : 'padre').'@colegio.test';
                $u = $cuenta($t->user_id, 'tutor', $f[0], $mail);
                $actualizar('tutores', $t->id, ['email' => $mail,'user_id' => $u]);
                $mail2 = 'familia'.($j + 1).'.'.($f[4] ? 'padre' : 'madre').'@colegio.test';
                $u2 = $cuenta(null, 'tutor', $f[1].' '.$f[2].' '.$f[3], $mail2);
                $t2 = $crear('tutores', ['nombres' => $f[1],'apellido_paterno' => $f[2],'apellido_materno' => $f[3],'email' => $mail2,'user_id' => $u2]);
                for ($k = 0;$k < 2;$k++) {
                    $n = $j * 2 + $k + 1;
                    $num = sprintf('%02d', $n);
                    $a = $obtener('alumnos', 'matricula', 'DEMO8B-'.$num);
                    $v = DB::table('alumno_tutor')->where('alumno_id', $a->id)->where('tutor_id', $t->id)->first();
                    if (!$v || DB::table('alumno_tutor')->where('alumno_id', $a->id)->count() !== 1) {
                        throw new RuntimeException('Vínculos originales modificados; no se sobrescribirán.');
                    }
                    $ap = $f[4] ? $f[2] : $t->apellido_paterno;
                    $am = $f[4] ? $t->apellido_paterno : $f[2];
                    $mat = '2026'.sprintf('%04d', 100 + $n);
                    $mail = 'alumno.'.$mat.'@colegio.test';
                    $u3 = $cuenta($a->user_id, 'alumno', $a->nombres.' '.$ap.' '.$am, $mail);
                    $actualizar('alumnos', $a->id, ['matricula' => $mat,'apellido_paterno' => $ap,'apellido_materno' => $am,'user_id' => $u3]);
                    $actualizar('alumno_tutor', $v->id, ['parentesco' => $f[4] ? 'Madre' : 'Padre']);
                    $crear('alumno_tutor', ['alumno_id' => $a->id,'tutor_id' => $t2,'parentesco' => $f[4] ? 'Padre' : 'Madre','es_principal' => false]);
                    // No generar CURP oficiales, teléfonos de terceros ni expedientes falsos.
                    DB::table('calificaciones')->whereIn('inscripcion_id', DB::table('inscripciones')->select('id')->where('alumno_id', $a->id))->where('observaciones', 'Evaluación ficticia de demostración')->update(['observaciones' => ['Participación constante y tareas completas.','Buen desempeño en las actividades del periodo.','Conviene reforzar los contenidos vistos en clase.'][$n % 3],'updated_at' => now()]);
                }
            }
            foreach (['Colegiatura demo 8B' => 'Colegiatura mensual','Material escolar demo 8B' => 'Material didáctico anual'] as $old => $new) {
                $c = $obtener('conceptos_pago', 'nombre', $old);
                if (DB::table('conceptos_pago')->where('nombre', $new)->where('id', '<>', $c->id)->exists()) {
                    $new .= ' (primaria)';
                }
                $actualizar('conceptos_pago', $c->id, ['nombre' => $new]);
                // Modificar únicamente las referencias de los cargos sintéticos originales.
                $cargos = DB::table('cargos_escolares')->where('concepto_pago_id', $c->id)->where('referencia', 'like', 'DEMO8B-C%')->get();
                if ($cargos->count() !== 12) {
                    throw new RuntimeException('Cargos originales modificados.');
                }
                foreach ($cargos as $cargo) {
                    $actualizar('cargos_escolares', $cargo->id, ['concepto' => $new,'referencia' => 'CE-2026-'.substr($cargo->referencia, 8)]);
                    foreach (DB::table('pagos')->where('cargo_id', $cargo->id)->where('folio', 'like', 'DEMO8B-P%')->get() as $p) {
                        $d = ['concepto' => $new,'folio' => 'REC-2026-'.substr($p->folio, 8)];
                        if ($p->motivo_cancelacion === 'Cancelación ficticia de demostración') {
                            $d['motivo_cancelacion'] = 'Corrección de registro de caja';
                        }
                        $actualizar('pagos',$p->id,$d);
                    }
                }
            }
            Bitacora::registrar('poblacion10d.cargada','poblacion_escolar',null,['alumnos' => 12,'familias' => 6,'tutores' => 12,'vinculos' => 24,'docentes' => 3,'horarios' => $totalHorarios,'nota' => 'Registros sintéticos para evaluación local; no corresponden a personas reales.']);
            return true;
        }, 3);
        if (!$hecho) {
            $this->command?->info('La población ya se completó. No se modificaron datos.');
            return;
        }
        $this->command?->info('Población completada: 12 alumnos, 12 padres, 24 vínculos, 3 docentes, horarios de lunes a viernes completados.');
        $this->command?->warn('Cuentas ficticias locales. Las claves nuevas solo se muestran una vez; 2FA sigue obligatorio.');
        $this->command?->table(['Correo','Contraseña'],$credenciales);
    }
}
