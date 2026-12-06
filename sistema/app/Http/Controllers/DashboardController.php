<?php

namespace App\Http\Controllers;

use App\Services\ReglasEscolares;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        return match ($user->rol) {
            'administrador', 'direccion', 'secretaria', 'rh' => $this->panel($request),
            'cajero' => redirect()->route('finanzas.index'),
            'tutor' => redirect()->route('tutor.index'),
            'docente' => redirect()->route('seguimiento.docente'),
            'alumno' => redirect()->route('seguimiento.alumno'),
            default => abort(403),
        };
    }

    private function panel(Request $request)
    {
        $user = $request->user();
        $hoy = now('America/Monterrey');
        $ciclos = DB::table('ciclos_escolares')->where('activo', true)->where('fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('fecha_fin', '>', 'fecha_inicio')->orderByDesc('fecha_inicio')->pluck('nombre');
        $indicadores = [];
        $movimientos = collect();
        $avisos = [];
        if ($user->tieneRol('administrador', 'direccion', 'secretaria')) {
            $indicadores[] = ['Alumnos activos', DB::table('alumnos')->where('estatus', 'Activo')->count(), 'Alumnos registrados con estado activo'];
            $indicadores[] = ['Grupos en ciclos activos', DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->count(), 'Todos los ciclos activos'];
        }
        if ($user->tieneRol('administrador', 'direccion', 'rh')) {
            $indicadores[] = ['Docentes activos', DB::table('docentes')->where('estatus', 'Activo')->count(), 'Personal docente'];
        }
        if ($user->tieneRol('rh')) {
            $indicadores[] = ['Docentes inactivos', DB::table('docentes')->where('estatus', 'Inactivo')->count(), 'Historial del personal'];
        }
        if ($user->tieneRol('secretaria')) {
            $indicadores[] = ['Tutores registrados', DB::table('tutores')->count(), 'Contactos familiares'];
        }
        if ($user->tieneRol('administrador', 'direccion')) {
            // Los pagos existentes guardan fecha en la zona de aplicación (UTC en la rama revisada).
            $inicio = $hoy->copy()->startOfMonth()->setTimezone(config('app.timezone'));
            $fin = $hoy->copy()->startOfMonth()->addMonth()->setTimezone(config('app.timezone'));
            $ingresos = DB::table('pagos')->where('estatus', 'Pagado')->where('fecha_pago', '>=', $inicio->toDateTimeString())->where('fecha_pago', '<', $fin->toDateTimeString())->sum('importe');
            $abonos = DB::table('pagos')->where('estatus', 'Pagado')->whereNotNull('cargo_id')->groupBy('cargo_id')->selectRaw('cargo_id, SUM(importe) AS abonado');
            $cargos = DB::table('cargos_escolares as c')->leftJoinSub($abonos, 'ab', 'ab.cargo_id', '=', 'c.id')->whereRaw('c.importe > COALESCE(ab.abonado,0)');
            $saldo = (clone $cargos)->sum(DB::raw('c.importe - COALESCE(ab.abonado,0)'));
            $indicadores[] = ['Ingresos del mes', '$'.number_format($ingresos, 2).' MXN', 'Pagos válidos · '.$hoy->format('m/Y')];
            $indicadores[] = ['Saldo pendiente', '$'.number_format($saldo, 2).' MXN', 'Todos los cargos con saldo, incluso ciclos anteriores'];
            $vencidos = (clone $cargos)->where('c.vence', '<', $hoy->toDateString())->count();
            $proximos = (clone $cargos)->whereBetween('c.vence', [$hoy->toDateString(),$hoy->copy()->addDays(7)->toDateString()])->count();
            $avisos = [['Cargos vencidos', $vencidos, 'Con saldo pendiente'],['Próximos vencimientos', $proximos, 'Desde hoy hasta los próximos 7 días']];
        }
        if ($user->tieneRol('administrador')) {
            $movimientos = DB::table('pagos as p')->join('inscripciones as i', 'i.id', '=', 'p.inscripcion_id')->join('alumnos as a', 'a.id', '=', 'i.alumno_id')->select('p.id', 'p.concepto', 'p.importe', 'p.estatus', 'p.fecha_pago', 'a.nombres', 'a.apellido_paterno', 'a.apellido_materno')->orderByDesc('p.fecha_pago')->orderByDesc('p.id')->limit(6)->get();
        }
        $accesos = match ($user->rol) {
            'administrador' => [['alumnos','Alumnos','Consulta y registra expedientes'],['escolar.inscripciones','Inscripciones','Asigna alumnos a grupos'],['finanzas.index','Cargos y cobros','Consulta saldos y registra abonos'],['reportes.index','Reportes','Consulta indicadores por ciclo']],
            'secretaria' => [['alumnos','Alumnos','Gestiona expedientes'],['escolar.inscripciones','Inscripciones','Consulta y registra inscripciones'],['escolar.tutores','Tutores','Gestiona contactos familiares'],['grupos','Grupos','Organiza grupos escolares']],
            'direccion' => [['reportes.index','Reportes institucionales','Consulta cifras académicas y financieras']],
            'rh' => [['docentes','Personal docente','Registra y actualiza los datos del personal']],
            default => [],
        };
        return response()->view('home',compact('user','ciclos','indicadores','movimientos','avisos','accesos'))->header('Cache-Control','private, no-store');
    }
}
