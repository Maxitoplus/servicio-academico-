<?php

namespace App\Http\Controllers;

use App\Services\ConfiguracionEscolar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InformeIndividualController extends Controller
{
    private function inscripciones(Request $request)
    {
        $q = DB::table('inscripciones as i')->join('alumnos as a', 'a.id', '=', 'i.alumno_id')->join('grupos as g', 'g.id', '=', 'i.grupo_id')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id');
        $u = $request->user();
        if ($u->rol === 'alumno') {
            $q->where('a.user_id', $u->id);
        } elseif ($u->rol === 'tutor') {
            $q->whereExists(fn ($x) => $x->selectRaw('1')->from('alumno_tutor as at')->join('tutores as t', 't.id', '=', 'at.tutor_id')->whereColumn('at.alumno_id', 'a.id')->where('t.user_id', $u->id));
        } else {
            abort_unless(in_array($u->rol, ['administrador','direccion','secretaria','cajero'], true), 403);
        }
        return $q->select('i.id', 'i.grupo_id', 'i.estatus', 'a.id as alumno_id', 'a.matricula', 'a.nombres', 'a.apellido_paterno', 'a.apellido_materno', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo');
    }

    private function permitir(Request $request, string $tipo): void
    {
        $roles = match($tipo) {
            'academico','materias' => ['administrador','direccion','secretaria','tutor','alumno'],
            'cuenta' => ['administrador','direccion','cajero','tutor','alumno'],
            default => abort(404),
        };
        abort_unless(in_array($request->user()->rol, $roles, true), 403);
    }

    private function cargos()
    {
        $abonos = DB::table('pagos')->where('estatus', 'Pagado')->whereNotNull('cargo_id')->groupBy('cargo_id', 'inscripcion_id')->selectRaw('cargo_id, inscripcion_id, SUM(importe) as abonado');
        return DB::table('cargos_escolares as ca')->leftJoinSub($abonos, 'ab', fn ($j) => $j->on('ab.cargo_id', '=', 'ca.id')->on('ab.inscripcion_id', '=', 'ca.inscripcion_id'))->select('ca.*')->selectRaw('COALESCE(ab.abonado,0) as abonado, ca.importe-COALESCE(ab.abonado,0) as saldo');
    }

    public function index(Request $request)
    {
        $d = $request->validate(['buscar' => 'nullable|string|max:120','ciclo' => 'nullable|integer|exists:ciclos_escolares,id','tipo' => ['nullable',Rule::in(['academico','materias','cuenta'])],'pendientes' => 'nullable|boolean']);
        $tipo = $d['tipo'] ?? ($request->user()->rol === 'cajero' ? 'cuenta' : 'academico');
        $this->permitir($request, $tipo);
        // Los familiares consultan su propio portal, no el buscador institucional.
        if ($request->user()->tieneRol('alumno', 'tutor')) {
            $ruta = $request->user()->tieneRol('alumno') ? 'seguimiento.alumno' : 'tutor.index';
            $panel = match($tipo) {
                'academico' => 'calificaciones','materias' => 'materias','cuenta' => 'finanzas'
            };
            return redirect()->to(route($ruta).'#portal-'.$panel);
        }
        $pendientes = ($d['pendientes'] ?? false) && $tipo === 'cuenta';
        $q = $this->inscripciones($request);
        if (!empty($d['buscar'])) {
            $b = '%'.$d['buscar'].'%';
            $q->where(fn ($x) => $x->where('a.matricula', 'like', $b)->orWhere('a.nombres', 'like', $b)->orWhere('a.apellido_paterno', 'like', $b)->orWhere('a.apellido_materno', 'like', $b));
        }
        if (!empty($d['ciclo'])) {
            $q->where('g.ciclo_escolar_id', $d['ciclo']);
        }
        if ($tipo === 'cuenta') {
            $saldos = DB::query()->fromSub($this->cargos(), 's')->where('s.saldo', '>', 0)->groupBy('s.inscripcion_id')->selectRaw('s.inscripcion_id,SUM(s.saldo) as pendiente');
            $q->leftJoinSub($saldos, 'sa', 'sa.inscripcion_id', '=', 'i.id')->selectRaw('COALESCE(sa.pendiente,0) as pendiente');
            if ($pendientes) {
                $q->where('sa.pendiente', '>', 0);
            }
        }
        $registros = $q->orderBy('a.apellido_paterno')->orderBy('a.nombres')->orderByDesc('c.fecha_inicio')->orderBy('i.id')->paginate(20)->withQueryString();
        $ciclos = DB::table('ciclos_escolares')->orderByDesc('fecha_inicio')->get();
        return response()->view('informes.index', compact('registros', 'ciclos', 'tipo', 'pendientes', 'd'))->header('Cache-Control', 'private, no-store');
    }

    public function ver(Request $request, int $id, string $tipo, ConfiguracionEscolar $configuracion)
    {
        $this->permitir($request, $tipo);
        $d = $request->validate(['pdf' => 'nullable|boolean']);
        $inscripcion = $this->inscripciones($request)->where('i.id', $id)->first();
        abort_unless($inscripcion, 404);
        $materias = $notas = $cargos = $pagos = collect();
        if ($tipo === 'academico' || $tipo === 'materias') {
            $materias = DB::table('grupo_materias as gm')->join('materias as m', 'm.id', '=', 'gm.materia_id')->leftJoin('docentes as d', 'd.id', '=', 'gm.docente_id')->where('gm.grupo_id', $inscripcion->grupo_id)->select('gm.id', 'm.clave', 'm.nombre as materia', 'd.nombres as docente', 'd.apellidos')->orderBy('m.nombre')->get();
            if ($tipo === 'academico') {
                $notas = DB::table('calificaciones as ca')->join('grupo_materias as gm', 'gm.id', '=', 'ca.grupo_materia_id')->join('materias as m', 'm.id', '=', 'gm.materia_id')->where('ca.inscripcion_id', $id)->where('gm.grupo_id', $inscripcion->grupo_id)->select('m.nombre as materia', 'ca.periodo', 'ca.calificacion', 'ca.observaciones')->orderBy('m.nombre')->orderBy('ca.periodo')->get();
            }
        } else {
            $cargos = $this->cargos()->where('ca.inscripcion_id', $id)->orderBy('ca.vence')->orderBy('ca.id')->get();
            $pagos = DB::table('pagos')->where('inscripcion_id', $id)->select('folio', 'concepto', 'periodo', 'importe', 'estatus', 'fecha_pago', 'cargo_id')->orderBy('fecha_pago')->get();
        }
        $escuela = $configuracion->datos();
        $datos = compact('inscripcion', 'tipo', 'materias', 'notas', 'cargos', 'pagos', 'escuela');
        if (!empty($d['pdf'])) {
            $opciones = new \Dompdf\Options();
            $opciones->setIsRemoteEnabled(false);
            $opciones->setIsPhpEnabled(false);
            $pdf = new \Dompdf\Dompdf($opciones);
            $pdf->loadHtml(view('informes.pdf',$datos)->render(),'UTF-8');
            $pdf->setPaper('letter','portrait');
            $pdf->render();
            return response($pdf->output(),200,['Content-Type' => 'application/pdf','Content-Disposition' => 'attachment; filename="informe-'.$tipo.'-'.$id.'.pdf"','Cache-Control' => 'private, no-store']);
        }
        return response()->view('informes.ver',$datos)->header('Cache-Control','private, no-store');
    }
}
