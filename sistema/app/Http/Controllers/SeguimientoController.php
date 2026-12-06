<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Services\ReglasEscolares;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class SeguimientoController extends Controller
{
    private const DIAS = [1 => 'Lunes',2 => 'Martes',3 => 'Miércoles',4 => 'Jueves',5 => 'Viernes'];

    private function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
    private function vista(string $nombre, array $datos)
    {
        return response()->view('seguimiento.'.$nombre, $datos)->header('Cache-Control', 'private, no-store');
    }
    public function cuentas()
    {
        $docentes = DB::table('docentes as d')->leftJoin('users as u', 'u.id', '=', 'd.user_id')->select('d.id', 'd.nombres', 'd.apellidos', 'd.numero_empleado as clave', 'u.email as cuenta', 'd.user_id')->orderBy('d.nombres')->paginate(12, ['*'], 'docentes');
        $alumnos = DB::table('alumnos as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')->select('a.id', 'a.nombres', 'a.apellido_paterno as apellidos', 'a.matricula as clave', 'u.email as cuenta', 'a.user_id')->orderBy('a.matricula')->paginate(12, ['*'], 'alumnos');
        $cuentas = [];
        foreach (['docentes' => 'docente','alumnos' => 'alumno'] as $tabla => $rol) {
            $cuentas[$tabla] = DB::table('users')->where('rol', $rol)->where('activo', true)->whereNotIn('id', DB::table($tabla)->whereNotNull('user_id')->select('user_id'))->orderBy('email')->pluck('email', 'id');
        }
        return $this->vista('cuentas', compact('docentes', 'alumnos', 'cuentas'));
    }
    public function vincular(Request $request, string $tipo, int $id)
    {
        $rol = match($tipo) {
            'docentes' => 'docente','alumnos' => 'alumno',default => abort(404)
        };
        $d = $request->validate(['user_id' => ['required','integer',Rule::exists('users', 'id')->where('rol', $rol)->where('activo', true)]]);
        try {
            DB::transaction(function () use ($tipo, $id, $d) {
                $p = DB::table($tipo)->where('id', $id)->lockForUpdate()->first();
                abort_unless($p, 404);
                if ($p->user_id !== null) {
                    $this->error('user_id', 'Este perfil ya tiene una cuenta. No se reasigna automáticamente.');
                }
                if (DB::table($tipo)->where('user_id', $d['user_id'])->exists()) {
                    $this->error('user_id', 'La cuenta ya está vinculada.');
                }
                DB::table($tipo)->where('id', $id)->update(['user_id' => $d['user_id'],'updated_at' => now()]);
                \App\Services\Bitacora::registrar('cuenta.vinculada', $tipo, $id, ['user_id' => $d['user_id']]);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $this->error('user_id', 'La cuenta ya está vinculada.');
        }
        return back()->with('exito', 'Cuenta vinculada.');
    }
    private function materias()
    {
        return DB::table('grupo_materias as gm')->join('grupos as g', 'g.id', '=', 'gm.grupo_id')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->join('materias as m', 'm.id', '=', 'gm.materia_id')->leftJoin('docentes as d', 'd.id', '=', 'gm.docente_id')
            ->select('gm.id', 'gm.grupo_id', 'gm.docente_id', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo', 'm.nombre as materia', 'd.nombres as docente', 'd.apellidos');
    }
    private function horariosQuery()
    {
        return DB::table('horarios as h')->join('grupo_materias as gm', 'gm.id', '=', 'h.grupo_materia_id')->join('grupos as g', 'g.id', '=', 'gm.grupo_id')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->join('materias as m', 'm.id', '=', 'gm.materia_id')->leftJoin('docentes as d', 'd.id', '=', 'gm.docente_id')->select('h.*', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo', 'm.nombre as materia', 'd.nombres as docente', 'd.apellidos');
    }
    public function horarios(Request $request)
    {
        $d = $request->validate(['grupo_id' => 'nullable|integer|exists:grupos,id']);
        $grupos = DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')
            ->select('g.id', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo', 'c.activo', 'c.fecha_inicio', 'c.fecha_fin')
            ->orderByDesc('c.activo')->orderByDesc('c.fecha_inicio')->orderBy('g.grado')->orderBy('g.nombre_grupo')->get();
        foreach ($grupos as $g) {
            $g->activo = ReglasEscolares::cicloDisponible($g);
        }
        $conClases = $this->horariosQuery()->select('g.id')->distinct()->pluck('g.id')->map(fn ($id) => (int)$id)->all();
        $grupo = isset($d['grupo_id']) ? $grupos->firstWhere('id', (int)$d['grupo_id']) :
            ($grupos->first(fn ($g) => $g->activo && in_array((int)$g->id, $conClases, true)) ?? $grupos->first());
        $materias = $grupo ? $this->materias()->where('gm.grupo_id', $grupo->id)->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->where('m.activa', true)->where('d.estatus', 'Activo')->orderBy('m.nombre')->get() : collect();
        $horarios = $grupo ? $this->horariosQuery()->where('g.id', $grupo->id)->orderBy('h.dia')->orderBy('h.inicio')->orderBy('h.id')->get() : collect();
        $dias = self::DIAS;
        ['filas' => $filas,'conflictos' => $conflictos] = \App\Services\HorarioSemanal::construir($horarios, $dias);
        return $this->vista('horarios', compact('grupos', 'grupo', 'materias', 'horarios', 'dias', 'filas', 'conflictos'));
    }
    public function guardarHorario(Request $request)
    {
        $d = $request->validate(['grupo_materia_id' => 'required|integer|exists:grupo_materias,id','dia' => 'required|integer|between:1,5','inicio' => 'required|date_format:H:i','fin' => 'required|date_format:H:i|after:inicio','aula' => 'nullable|string|max:50']);
        try {
            DB::transaction(function () use ($d) {
                DB::table('ciclos_escolares')->orderBy('id')->lockForUpdate()->get();
                $prev = DB::table('grupo_materias')->find($d['grupo_materia_id']);
                abort_unless($prev, 404);
                $g = DB::table('grupos')->where('id', $prev->grupo_id)->lockForUpdate()->first();
                abort_unless($g, 404);
                $gm = DB::table('grupo_materias')->where('id', $prev->id)->lockForUpdate()->first();
                abort_unless($gm, 404);
                if (!$gm->docente_id || !DB::table('ciclos_escolares')->where('id', $g->ciclo_escolar_id)->where('activo', true)->where('fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('fecha_fin', '>', 'fecha_inicio')->exists() || !DB::table('materias')->where('id', $gm->materia_id)->where('activa', true)->exists()) {
                    $this->error('grupo_materia_id', 'Selecciona una materia activa con docente en un ciclo activo.');
                }
                $doc = DB::table('docentes')->where('id', $gm->docente_id)->lockForUpdate()->first();
                if (!$doc || $doc->estatus !== 'Activo') {
                    $this->error('grupo_materia_id', 'El docente debe estar activo.');
                }
                $cicloActual = DB::table('ciclos_escolares')->where('id', $g->ciclo_escolar_id)->first();
                $ocupado = DB::table('horarios as h')->join('grupo_materias as gm', 'gm.id', '=', 'h.grupo_materia_id')->join('grupos as g', 'g.id', '=', 'gm.grupo_id')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->where('c.fecha_inicio', '<=', $cicloActual->fecha_fin)->where('c.fecha_fin', '>=', $cicloActual->fecha_inicio)->where('h.dia', $d['dia'])->where('h.inicio', '<', $d['fin'].':00')->where('h.fin', '>', $d['inicio'].':00')->where(function ($q) use ($gm, $d) {
                    $q->where('gm.grupo_id', $gm->grupo_id)->orWhere('gm.docente_id', $gm->docente_id);
                    if (!empty($d['aula'])) {
                        $q->orWhereRaw('LOWER(TRIM(h.aula)) = ?', [mb_strtolower(trim($d['aula']), 'UTF-8')]);
                    }
                })->select('h.id')->lockForUpdate()->first();
                if ($ocupado) {
                    $this->error('inicio', 'El grupo, el docente o el aula ya está ocupado en ese horario.');
                }
                $horarioId = DB::table('horarios')->insertGetId($d + ['created_at' => now(),'updated_at' => now()]);
                \App\Services\Bitacora::registrar('horario.creado', 'horarios', $horarioId, ['grupo_materia_id' => $d['grupo_materia_id'],'dia' => $d['dia'],'inicio' => $d['inicio'],'fin' => $d['fin']]);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $this->error('inicio', 'El horario ya existe.');
        }
        return back()->with('exito', 'Horario registrado.');
    }
    public function quitarHorario(int $id)
    {
        DB::transaction(function () use ($id) {
            $h = DB::table('horarios')->find($id);
            abort_unless($h, 404);
            $gm = DB::table('grupo_materias')->find($h->grupo_materia_id);
            abort_unless($gm, 404);
            DB::table('grupos')->where('id', $gm->grupo_id)->lockForUpdate()->first();
            $ciclo = DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->where('g.id', $gm->grupo_id)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->value('c.activo');
            abort_unless($ciclo, 403);
            abort_unless(DB::table('horarios')->where('id', $id)->delete(), 404);
            \App\Services\Bitacora::registrar('horario.retirado', 'horarios', $id, ['grupo_materia_id' => $h->grupo_materia_id]);
        }, 3);
        return back()->with('exito', 'Horario retirado. No se modificaron las calificaciones.');
    }
    private function docenteId(Request $request): ?int
    {
        $id = DB::table('docentes')->where('user_id', $request->user()->id)->where('estatus', 'Activo')->value('id');
        return $id === null ? null : (int)$id;
    }
    public function docente(Request $request)
    {
        $docente = $this->docenteId($request);
        $asignaciones = $docente ? $this->materias()->where('gm.docente_id', $docente)->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->where('m.activa', true)->orderBy('g.grado')->orderBy('m.nombre')->get() : collect();
        $horarios = $docente ? $this->horariosQuery()->where('gm.docente_id', $docente)->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->orderBy('h.dia')->orderBy('h.inicio')->get() : collect();
        $dias = self::DIAS;
        return $this->vista('docente', compact('docente', 'asignaciones', 'horarios', 'dias'));
    }
    private function asignacionDocente(Request $request, int $id)
    {
        $docente = $this->docenteId($request);
        abort_unless($docente, 404);
        $gm = $this->materias()->where('gm.id', $id)->where('gm.docente_id', $docente)->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->where('m.activa', true)->first();
        abort_unless($gm, 404);
        return $gm;
    }
    public function grupoDocente(Request $request, int $id)
    {
        $gm = $this->asignacionDocente($request, $id);
        $periodos = config('calificaciones.periodos');
        $d = $request->validate(['periodo' => ['nullable',Rule::in($periodos)]]);
        $periodo = $d['periodo'] ?? $periodos[0];
        $alumnos = DB::table('inscripciones as i')->join('alumnos as a', 'a.id', '=', 'i.alumno_id')->leftJoin('calificaciones as ca', function ($j) use ($gm, $periodo) {
            $j->on('ca.inscripcion_id', '=', 'i.id')->where('ca.grupo_materia_id', $gm->id)->where('ca.periodo', $periodo);
        })->where('i.grupo_id', $gm->grupo_id)->where('i.estatus', 'Activa')->where('a.estatus', 'Activo')->select('i.id', 'a.matricula', 'a.nombres', 'a.apellido_paterno', 'a.apellido_materno', 'ca.calificacion', 'ca.observaciones')->orderBy('a.apellido_paterno')->paginate(20)->withQueryString();
        return $this->vista('grupo-docente', compact('gm', 'alumnos', 'periodos', 'periodo'));
    }
    public function guardarNota(Request $request, int $id)
    {
        $gm = $this->asignacionDocente($request, $id);
        $d = $request->validate(['inscripcion_id' => 'required|integer','periodo' => ['required',Rule::in(config('calificaciones.periodos'))],'calificacion' => ['required','numeric','decimal:0,2','between:'.config('calificaciones.minima').','.config('calificaciones.maxima')],'observaciones' => 'nullable|string|max:500']);
        try {
            DB::transaction(function () use ($request, $gm, $d) {
                DB::table('grupos')->where('id', $gm->grupo_id)->lockForUpdate()->first();
                $actual = DB::table('grupo_materias')->where('id', $gm->id)->lockForUpdate()->first();
                abort_unless($actual && (int)$actual->docente_id === $this->docenteId($request), 404);
                $this->asignacionDocente($request, $gm->id);
                if (!DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->where('g.id', $gm->grupo_id)->where('c.fecha_inicio', '<=', ReglasEscolares::hoy())->exists()) {
                    $this->error('periodo', 'El ciclo escolar todavía no comienza.');
                }
                $i = DB::table('inscripciones')->where('id', $d['inscripcion_id'])->where('grupo_id', $actual->grupo_id)->where('estatus', 'Activa')->lockForUpdate()->first();
                abort_unless($i, 404);
                abort_unless(DB::table('alumnos')->where('id', $i->alumno_id)->where('estatus', 'Activo')->exists(), 404);
                $notaId = DB::table('calificaciones')->insertGetId($d + ['grupo_materia_id' => $actual->id,'created_at' => now(),'updated_at' => now()]);
                \App\Services\Bitacora::registrar('calificacion.registrada', 'calificaciones', $notaId, ['inscripcion_id' => $d['inscripcion_id'],'grupo_materia_id' => $actual->id,'periodo' => $d['periodo'],'calificacion' => $d['calificacion']]);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $this->error('calificacion', 'Ya existe una calificación para este alumno, materia y periodo.');
        }
        return redirect()->route('seguimiento.docente.grupo', ['id' => $id,'periodo' => $d['periodo']])->with('exito', 'Calificación registrada.');
    }
    private function alumnosPermitidos(Request $request)
    {
        $q = DB::table('alumnos as a');
        if ($request->user()->tieneRol('tutor')) {
            $q->whereExists(function ($x) use ($request) {
                $x->selectRaw('1')->from('alumno_tutor as at')->join('tutores as t', 't.id', '=', 'at.tutor_id')->whereColumn('at.alumno_id', 'a.id')->where('t.user_id', $request->user()->id);
            });
        } elseif ($request->user()->tieneRol('alumno')) {
            $q->where('a.user_id', $request->user()->id);
        } else {
            abort(403);
        }
        return $q;
    }
    private function inscripcionesPermitidas(Request $request)
    {
        return DB::table('inscripciones')->whereIn('alumno_id', $this->alumnosPermitidos($request)->select('a.id'));
    }
    public function familia(Request $request)
    {
        $d = $request->validate(['alumno' => 'nullable|integer','inscripcion' => 'nullable|integer']);
        $alumnos = $this->alumnosPermitidos($request)->select('a.id', 'a.matricula', 'a.nombres', 'a.apellido_paterno', 'a.apellido_materno', 'a.estatus')->orderBy('a.nombres')->get();
        $alumno = isset($d['alumno']) ? $alumnos->firstWhere('id', $d['alumno']) : $alumnos->first();
        if (isset($d['alumno'])) {
            abort_unless($alumno, 404);
        }
        $inscripciones = $alumno ? DB::table('inscripciones as i')->join('grupos as g', 'g.id', '=', 'i.grupo_id')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->where('i.alumno_id', $alumno->id)->select('i.id', 'i.grupo_id', 'i.estatus', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo')->orderByDesc('c.activo')->orderByDesc('c.fecha_inicio')->orderByDesc('i.id')->get() : collect();
        $inscripcion = isset($d['inscripcion']) ? $inscripciones->firstWhere('id', $d['inscripcion']) : $inscripciones->first();
        if (isset($d['inscripcion'])) {
            abort_unless($inscripcion, 404);
        }
        $materias = $horarios = $calificaciones = $cargos = $pagos = $titulares = $companeros = collect();
        $saldo = 0;
        if ($inscripcion) {
            $materias = $this->materias()->where('gm.grupo_id', $inscripcion->grupo_id)->orderBy('m.nombre')->get();
            // Un alumno activo puede consultar únicamente nombres de su grupo activo actual.
            if ($request->user()->tieneRol('alumno') && $alumno->estatus === 'Activo' && $inscripcion->estatus === 'Activa'
                && DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->where('g.id', $inscripcion->grupo_id)->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->exists()) {
                $companeros = DB::table('inscripciones as i')->join('alumnos as a', 'a.id', '=', 'i.alumno_id')->where('i.grupo_id', $inscripcion->grupo_id)->where('i.estatus', 'Activa')->where('a.estatus', 'Activo')->where('a.id', '<>', $alumno->id)->select('a.nombres', 'a.apellido_paterno', 'a.apellido_materno')->orderBy('a.apellido_paterno')->orderBy('a.nombres')->get();
            }
            $horarios = $this->horariosQuery()->where('gm.grupo_id', $inscripcion->grupo_id)->orderBy('h.dia')->orderBy('h.inicio')->get();
            $titulares = DB::table('grupo_docente as gd')->join('docentes as d', 'd.id', '=', 'gd.docente_id')->where('gd.grupo_id', $inscripcion->grupo_id)->where('gd.tipo_asignacion', 'Titular')->select('d.nombres', 'd.apellidos')->get();
            $calificaciones = DB::table('calificaciones as ca')->join('grupo_materias as gm', 'gm.id', '=', 'ca.grupo_materia_id')->join('materias as m', 'm.id', '=', 'gm.materia_id')->where('ca.inscripcion_id', $inscripcion->id)->where('gm.grupo_id', $inscripcion->grupo_id)->select('m.nombre as materia', 'ca.periodo', 'ca.calificacion', 'ca.observaciones')->orderBy('ca.periodo')->orderBy('m.nombre')->get();
            $abonos = DB::table('pagos')->where('estatus', 'Pagado')->where('inscripcion_id', $inscripcion->id)->whereNotNull('cargo_id')->groupBy('cargo_id')->selectRaw('cargo_id,SUM(importe) as abonado');
            $cargos = DB::table('cargos_escolares as c')->leftJoinSub($abonos, 'ab', 'ab.cargo_id', '=', 'c.id')->where('c.inscripcion_id', $inscripcion->id)->select('c.*')->selectRaw('COALESCE(ab.abonado,0) as abonado,c.importe-COALESCE(ab.abonado,0) as saldo')->orderBy('c.vence')->get();
            $saldo = $cargos->sum('saldo');
            $pagos = DB::table('pagos')->where('inscripcion_id', $inscripcion->id)->orderByDesc('fecha_pago')->select('id', 'folio', 'concepto', 'importe', 'fecha_pago', 'estatus')->get();
        }
        $dias = self::DIAS;
        $esTutor = $request->user()->tieneRol('tutor');
        return $this->vista('familia', compact('alumnos', 'alumno', 'inscripciones', 'inscripcion', 'materias', 'horarios', 'calificaciones', 'cargos', 'pagos', 'titulares', 'saldo', 'dias', 'esTutor', 'companeros'));
    }
    public function recibo(Request $request,int $id,PagoController $controlador)
    {
        $pago = Pago::whereIn('inscripcion_id',$this->inscripcionesPermitidas($request)->select('id'))->findOrFail($id);
        return $controlador->descargarPdf($pago);
    }
    public function ficha(Request $request,int $id)
    {
        $ab = DB::table('pagos')->where('estatus','Pagado')->whereNotNull('cargo_id')->groupBy('cargo_id')->selectRaw('cargo_id,SUM(importe) as abonado');
        $cargo = DB::table('cargos_escolares as c')->join('inscripciones as i','i.id','=','c.inscripcion_id')->join('alumnos as a','a.id','=','i.alumno_id')->join('grupos as g','g.id','=','i.grupo_id')->join('ciclos_escolares as ce','ce.id','=','g.ciclo_escolar_id')->leftJoinSub($ab,'ab','ab.cargo_id','=','c.id')->whereIn('c.inscripcion_id',$this->inscripcionesPermitidas($request)->select('id'))->where('c.id',$id)->select('c.*','a.matricula','a.nombres','a.apellido_paterno','a.apellido_materno','g.grado','g.nombre_grupo','ce.nombre as ciclo')->selectRaw('COALESCE(ab.abonado,0) as abonado,c.importe-COALESCE(ab.abonado,0) as saldo')->first();
        abort_unless($cargo,404);
        $opciones = new \Dompdf\Options();
        $opciones->setIsRemoteEnabled(false);
        $opciones->setIsPhpEnabled(false);
        $pdf = new \Dompdf\Dompdf($opciones);
        $pdf->loadHtml(view('finanzas.ficha',compact('cargo'))->render(),'UTF-8');
        $pdf->setPaper('letter','portrait');
        $pdf->render();
        return response()->streamDownload(fn () => print($pdf->output()),'cargo-'.$id.'.pdf',['Content-Type' => 'application/pdf','Cache-Control' => 'private, no-store']);
    }
}
