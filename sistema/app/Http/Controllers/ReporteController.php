<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate(['ciclo' => 'nullable|integer|exists:ciclos_escolares,id']);
        $ciclo = $f['ciclo'] ?? null;
        $ciclos = DB::table('ciclos_escolares')->orderByDesc('fecha_inicio')->get();
        $grupos = DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id');
        if ($ciclo) {
            $grupos->where('g.ciclo_escolar_id', $ciclo);
        }
        $ins = DB::table('inscripciones')->groupBy('grupo_id')->selectRaw("grupo_id, COUNT(*) AS inscripciones, SUM(CASE WHEN estatus = ? THEN 1 ELSE 0 END) AS activas", ['Activa']);
        $notas = DB::table('calificaciones as ca')->join('inscripciones as i', 'i.id', '=', 'ca.inscripcion_id')->join('grupo_materias as gm', 'gm.id', '=', 'ca.grupo_materia_id')->whereColumn('gm.grupo_id', 'i.grupo_id')->groupBy('i.grupo_id')->selectRaw('i.grupo_id, COUNT(*) AS cantidad, AVG(ca.calificacion) AS promedio');
        $academico = (clone $grupos)->leftJoinSub($ins, 'ins', 'ins.grupo_id', '=', 'g.id')->leftJoinSub($notas, 'n', 'n.grupo_id', '=', 'g.id')->select('g.id', 'g.grado', 'g.nombre_grupo', 'g.capacidad', 'c.nombre as ciclo')->selectRaw('COALESCE(ins.inscripciones,0) AS inscripciones, COALESCE(ins.activas,0) AS activas, COALESCE(n.cantidad,0) AS cantidad, n.promedio AS promedio')->orderByDesc('c.fecha_inicio')->orderBy('g.grado')->orderBy('g.nombre_grupo')->paginate(15, ['*'], 'academico')->withQueryString();
        $abonos = DB::table('pagos')->where('estatus', 'Pagado')->whereNotNull('cargo_id')->groupBy('cargo_id')->selectRaw('cargo_id, SUM(importe) AS abonado');
        $cargos = DB::table('cargos_escolares as ca')->join('inscripciones as i', 'i.id', '=', 'ca.inscripcion_id')->leftJoinSub($abonos, 'ab', 'ab.cargo_id', '=', 'ca.id')->groupBy('i.grupo_id')->selectRaw('i.grupo_id, SUM(ca.importe) AS cargos, SUM(COALESCE(ab.abonado,0)) AS abonado, SUM(CASE WHEN ca.importe > COALESCE(ab.abonado,0) THEN ca.importe - COALESCE(ab.abonado,0) ELSE 0 END) AS saldo');
        $historial = DB::table('pagos as p')->join('inscripciones as i', 'i.id', '=', 'p.inscripcion_id')->where('p.estatus', 'Pagado')->groupBy('i.grupo_id')->selectRaw('i.grupo_id, SUM(p.importe) AS recaudado');
        $finanzas = (clone $grupos)->leftJoinSub($cargos, 'ca', 'ca.grupo_id', '=', 'g.id')->leftJoinSub($historial, 'p', 'p.grupo_id', '=', 'g.id')->select('g.id', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo')->selectRaw('COALESCE(ca.cargos,0) AS cargos, COALESCE(ca.abonado,0) AS abonado, COALESCE(ca.saldo,0) AS saldo, COALESCE(p.recaudado,0) AS recaudado')->orderByDesc('c.fecha_inicio')->orderBy('g.grado')->orderBy('g.nombre_grupo')->paginate(15,['*'],'financiero')->withQueryString();
        return response()->view('reportes.index',compact('ciclos','ciclo','academico','finanzas'))->header('Cache-Control','private, no-store');
    }
}
