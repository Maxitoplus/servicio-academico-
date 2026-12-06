<?php

namespace App\Http\Controllers;

use App\Services\Bitacora;
use App\Services\ConfiguracionEscolar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdministracionController extends Controller
{
    public function configuracion(ConfiguracionEscolar $servicio)
    {
        return view('administracion.configuracion', ['datos' => $servicio->datos()]);
    }
    public function guardar(Request $r)
    {
        $d = $r->validate(['nombre' => 'required|string|max:120','telefono' => 'nullable|digits:10','correo' => 'nullable|email|max:150']);
        DB::transaction(function () use ($d) {
            DB::table('configuracion_escolar')->upsert([array_merge(['id' => 1,'telefono' => null,'correo' => null], $d, ['created_at' => now(),'updated_at' => now()])], ['id'], ['nombre','telefono','correo','updated_at']);
            Bitacora::registrar('configuracion.actualizada', 'configuracion_escolar', 1);
        });
        return back()->with('exito', 'Configuración guardada.');
    }
    public function bitacora(Request $r)
    {
        $d = $r->validate(['accion' => 'nullable|string|max:80','desde' => 'nullable|date_format:Y-m-d','hasta' => 'nullable|date_format:Y-m-d']);
        if (!empty($d['desde']) && !empty($d['hasta']) && $d['desde'] > $d['hasta']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['hasta' => 'La fecha final debe ser igual o posterior a la inicial.']);
        }
        $q = DB::table('bitacora_operaciones as b')->leftJoin('users as u', 'u.id', '=', 'b.usuario_id')->select('b.*', 'u.name as usuario');
        if (!empty($d['accion'])) {
            $q->where('b.accion', $d['accion']);
        }
        foreach (['desde' => '>=','hasta' => '<'] as $k => $op) {
            if (!empty($d[$k])) {
                $f = \Illuminate\Support\Carbon::parse($d[$k], 'America/Monterrey')->startOfDay();
                if ($k === 'hasta') {
                    $f->addDay();
                } $q->where('b.created_at', $op, $f->setTimezone(config('app.timezone'))->toDateTimeString());
            }
        }
        $registros = $q->orderByDesc('b.id')->paginate(20)->withQueryString();
        $acciones = DB::table('bitacora_operaciones')->distinct()->orderBy('accion')->pluck('accion');
        return response()->view('administracion.bitacora', compact('registros', 'acciones'))->header('Cache-Control', 'private, no-store');
    }
    public function respaldos()
    {
        $dir = storage_path('app/private/respaldos');
        $archivos = collect(glob($dir.DIRECTORY_SEPARATOR.'academico-*.sql') ?: [])->filter(fn ($f) => is_file($f) && !is_link($f))->map(fn ($f) => ['nombre' => basename($f),'bytes' => filesize($f),'fecha' => filemtime($f)])->sortByDesc('fecha')->values();
        return response()->view('administracion.respaldos', compact('archivos'))->header('Cache-Control','private, no-store');
    }
}
