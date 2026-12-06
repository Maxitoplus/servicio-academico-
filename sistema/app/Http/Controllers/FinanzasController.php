<?php

namespace App\Http\Controllers;

use App\Services\ReglasEscolares;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class FinanzasController extends Controller
{
    private function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }

    // Convertir DECIMAL a centavos sin operar con float.
    private function centavos($valor): int
    {
        $texto = (string)$valor;
        $negativo = str_starts_with($texto, '-');
        $partes = explode('.', ltrim($texto, '-'), 2);
        $centavos = (int)$partes[0] * 100 + (int)str_pad($partes[1] ?? '', 2, '0');
        return $negativo ? -$centavos : $centavos;
    }

    private function decimal(int $centavos): string
    {
        return intdiv($centavos, 100).'.'.str_pad((string)($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private function consultaCargos()
    {
        $abonos = DB::table('pagos')->where('estatus', 'Pagado')->whereNotNull('cargo_id')
            ->groupBy('cargo_id')->selectRaw('cargo_id, SUM(importe) as abonado');
        return DB::table('cargos_escolares as c')
            ->join('inscripciones as i', 'i.id', '=', 'c.inscripcion_id')
            ->join('alumnos as a', 'a.id', '=', 'i.alumno_id')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->join('ciclos_escolares as ce', 'ce.id', '=', 'g.ciclo_escolar_id')
            ->leftJoinSub($abonos, 'ab', 'ab.cargo_id', '=', 'c.id')
            ->select('c.*', 'a.matricula', 'a.nombres', 'a.apellido_paterno', 'a.apellido_materno', 'g.grado', 'g.nombre_grupo', 'ce.nombre as ciclo')
            ->selectRaw('COALESCE(ab.abonado,0) as abonado, c.importe - COALESCE(ab.abonado,0) as saldo');
    }

    private function filtros(Request $request)
    {
        $d = $request->validate([
            'buscar' => 'nullable|string|max:120','estado' => 'nullable|in:Pendiente,Parcial,Pagado,Vencido',
            'concepto' => 'nullable|integer|exists:conceptos_pago,id','ciclo' => 'nullable|integer|exists:ciclos_escolares,id',
            'grado' => 'nullable|integer|between:1,6','grupo' => 'nullable|string|max:10','mes' => 'nullable|date_format:Y-m',
            'desde' => 'nullable|date_format:Y-m-d','hasta' => 'nullable|date_format:Y-m-d',
        ]);
        if (!empty($d['desde']) && !empty($d['hasta']) && $d['desde'] > $d['hasta']) {
            $this->error('hasta', 'La fecha final debe ser posterior o igual a la inicial.');
        }
        $q = $this->consultaCargos();
        if (!empty($d['buscar'])) {
            $b = $d['buscar'];
            $q->where(function ($w) use ($b) {
                $w->where('a.matricula', 'like', "%$b%")->orWhere('c.referencia', 'like', "%$b%")
                  ->orWhere(function ($n) use ($b) {
                      foreach (preg_split('/\s+/u', trim($b), -1, PREG_SPLIT_NO_EMPTY) as $parte) {
                          $n->where(function ($p) use ($parte) {
                              $p->where('a.nombres', 'like', "%$parte%")->orWhere('a.apellido_paterno', 'like', "%$parte%")->orWhere('a.apellido_materno', 'like', "%$parte%");
                          });
                      }
                  });
            });
        }
        foreach (['grado' => 'g.grado','grupo' => 'g.nombre_grupo','mes' => 'c.periodo'] as $campo => $columna) {
            if (isset($d[$campo])) {
                $q->where($columna, $d[$campo]);
            }
        }
        if (!empty($d['concepto'])) {
            $q->where('c.concepto_pago_id', $d['concepto']);
        }
        if (!empty($d['ciclo'])) {
            $q->where('g.ciclo_escolar_id', $d['ciclo']);
        }
        if (!empty($d['desde'])) {
            $q->whereDate('c.vence', '>=', $d['desde']);
        }
        if (!empty($d['hasta'])) {
            $q->whereDate('c.vence', '<=', $d['hasta']);
        }
        match($d['estado'] ?? null) {
            'Pendiente' => $q->whereRaw('COALESCE(ab.abonado,0) = 0'),
            'Parcial' => $q->whereRaw('COALESCE(ab.abonado,0) > 0 AND COALESCE(ab.abonado,0) < c.importe'),
            'Pagado' => $q->whereRaw('COALESCE(ab.abonado,0) >= c.importe'),
            'Vencido' => $q->whereDate('c.vence', '<', now('America/Monterrey')->toDateString())->whereRaw('COALESCE(ab.abonado,0) < c.importe'),
            default => null,
        };
        return $q;
    }

    public function index(Request $request)
    {
        $q = $this->filtros($request);
        $resumen = DB::query()->fromSub(clone $q, 'r')->selectRaw('COALESCE(SUM(importe),0) as cargos, COALESCE(SUM(abonado),0) as abonado, COALESCE(SUM(saldo),0) as saldo')->first();
        $cargos = $q->orderBy('c.vence')->orderByDesc('c.id')->paginate(15)->withQueryString();
        $conceptos = DB::table('conceptos_pago')->orderBy('nombre')->get();
        $ciclos = DB::table('ciclos_escolares')->orderByDesc('fecha_inicio')->get();
        $grupos = DB::table('grupos')->distinct()->orderBy('nombre_grupo')->pluck('nombre_grupo');
        $inscripciones = DB::table('inscripciones as i')->join('alumnos as a', 'a.id', '=', 'i.alumno_id')->join('grupos as g', 'g.id', '=', 'i.grupo_id')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')
            ->where('i.estatus', 'Activa')->where('a.estatus', 'Activo')->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')
            ->select('i.id', 'a.matricula', 'a.nombres', 'a.apellido_paterno', 'a.apellido_materno', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo')->orderBy('a.matricula')->get();
        return response()->view('finanzas.index', compact('cargos', 'resumen', 'conceptos', 'ciclos', 'inscripciones', 'grupos'))->header('Cache-Control', 'private, no-store');
    }

    public function conceptos()
    {
        $conceptos = DB::table('conceptos_pago')->orderBy('nombre')->paginate(15);
        return view('finanzas.conceptos', compact('conceptos'));
    }

    private function reglasImporte(): array
    {
        return ['bail','required','regex:/^[0-9]{1,8}(\.[0-9]{1,2})?$/D','numeric','min:0.01','max:99999999.99'];
    }

    public function crearConcepto(Request $request)
    {
        $d = $request->validate(['nombre' => 'required|string|max:50|unique:conceptos_pago,nombre','importe' => $this->reglasImporte()]);
        try {
            DB::transaction(function () use ($d) {
                $id = DB::table('conceptos_pago')->insertGetId($d + ['activo' => true,'created_at' => now(),'updated_at' => now()]);
                \App\Services\Bitacora::registrar('concepto.creado', 'conceptos_pago', $id, ['importe' => $d['importe']]);
            });
        } catch (UniqueConstraintViolationException $e) {
            $this->error('nombre', 'El concepto ya existe.');
        }
        return back()->with('exito', 'Concepto registrado.');
    }

    public function actualizarConcepto(Request $request, int $id)
    {
        $d = $request->validate(['importe' => $this->reglasImporte(),'activo' => 'required|boolean']);
        abort_unless(DB::table('conceptos_pago')->where('id', $id)->exists(), 404);
        DB::transaction(function () use ($id, $d) {
            $anterior = DB::table('conceptos_pago')->where('id', $id)->lockForUpdate()->first();
            abort_unless($anterior, 404);
            DB::table('conceptos_pago')->where('id', $id)->update($d + ['updated_at' => now()]);
            \App\Services\Bitacora::registrar('concepto.actualizado', 'conceptos_pago', $id, ['importe_anterior' => $anterior->importe,'importe_nuevo' => $d['importe'],'activo' => $d['activo']]);
        });
        return back()->with('exito', 'Concepto actualizado. Los cargos anteriores conservan su importe.');
    }

    public function crearCargo(Request $request)
    {
        $d = $request->validate(['inscripcion_id' => 'required|integer|exists:inscripciones,id','concepto_pago_id' => 'required|integer|exists:conceptos_pago,id','periodo' => ['required','regex:/^[0-9]{4}-(0[1-9]|1[0-2])$/D'],'vence' => ['required','date_format:Y-m-d','after_or_equal:'.now('America/Monterrey')->toDateString()]]);
        try {
            $id = DB::transaction(function () use ($d, $request) {
                $i = DB::table('inscripciones')->where('id', $d['inscripcion_id'])->lockForUpdate()->first();
                if (!$i || $i->estatus !== 'Activa' || !DB::table('alumnos')->where('id', $i->alumno_id)->where('estatus', 'Activo')->exists()) {
                    $this->error('inscripcion_id', 'Selecciona una inscripción activa de un alumno activo.');
                }
                $g = DB::table('grupos')->where('id', $i->grupo_id)->first();
                $ciclo = $g ? DB::table('ciclos_escolares')->where('id', $g->ciclo_escolar_id)->first() : null;
                if (!ReglasEscolares::cicloDisponible($ciclo)) {
                    $this->error('inscripcion_id', 'El ciclo debe estar habilitado y no vencido.');
                }
                if ($d['periodo'] < substr($ciclo->fecha_inicio, 0, 7) || $d['periodo'] > substr($ciclo->fecha_fin, 0, 7)) {
                    $this->error('periodo', 'El mes del cargo debe pertenecer al ciclo escolar de la inscripción.');
                }
                if ($d['vence'] < now('America/Monterrey')->toDateString()) {
                    $this->error('vence', 'La fecha límite no puede ser anterior a hoy.');
                }
                $c = DB::table('conceptos_pago')->where('id', $d['concepto_pago_id'])->lockForUpdate()->first();
                if (!$c || !$c->activo || $this->centavos($c->importe) <= 0) {
                    $this->error('concepto_pago_id', 'Selecciona un concepto activo con importe positivo.');
                }
                $cargoId = DB::table('cargos_escolares')->insertGetId($d + ['concepto' => $c->nombre,'importe' => $c->importe,'referencia' => 'C-'.Str::upper(Str::random(22)),'creado_por' => $request->user()->id,'created_at' => now(),'updated_at' => now()]);
                \App\Services\Bitacora::registrar('cargo.creado', 'cargos_escolares', $cargoId, ['importe' => $c->importe,'inscripcion_id' => $i->id,'vence' => $d['vence']]);
                return $cargoId;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $this->error('periodo', 'Ya existe un cargo para esa inscripción, concepto y mes.');
        }
        return redirect()->route('finanzas.cargos.ver', $id)->with('exito', 'Cargo generado. Ya puedes imprimir su ficha o registrar un abono.');
    }

    public function verCargo(int $id)
    {
        $cargo = $this->consultaCargos()->where('c.id', $id)->first();
        abort_unless($cargo, 404);
        $pagos = DB::table('pagos')->where('cargo_id', $id)->orderByDesc('id')->get();
        return response()->view('finanzas.cargo', compact('cargo', 'pagos'))->header('Cache-Control', 'private, no-store');
    }

    public function registrarPago(Request $request, int $id)
    {
        $d = $request->validate(['importe' => $this->reglasImporte(),'metodo_pago' => 'required|in:Efectivo,Transferencia,Tarjeta','token_pago' => ['required','regex:/^[A-Z0-9]{22}$/D']]);
        try {
            $pago = DB::transaction(function () use ($request, $id, $d) {
                $c = DB::table('cargos_escolares')->where('id', $id)->lockForUpdate()->first();
                abort_unless($c, 404);
                if (DB::table('pagos')->where('folio', 'P-'.$d['token_pago'])->exists()) {
                    $this->error('importe', 'Esta solicitud ya fue registrada. Consulta el historial.');
                }
                // Lectura actual bajo bloqueo: no depender de una instantánea previa de MariaDB.
                $movimientos = DB::table('pagos')->where('cargo_id', $id)->lockForUpdate()->get();
                $abonado = 0;
                foreach ($movimientos as $movimiento) {
                    if ((int)$movimiento->inscripcion_id !== (int)$c->inscripcion_id || $this->centavos($movimiento->importe) <= 0 || !in_array($movimiento->estatus, ['Pagado','Cancelado'], true)) {
                        $this->error('importe', 'El cargo tiene movimientos inconsistentes. Solicita revisión administrativa.');
                    }
                    if ($movimiento->estatus === 'Pagado') {
                        $abonado += $this->centavos($movimiento->importe);
                    }
                }
                $saldo = $this->centavos($c->importe) - $abonado;
                $monto = $this->centavos($d['importe']);
                if ($monto <= 0 || $monto > $saldo) {
                    $this->error('importe', 'El importe debe ser positivo y no superar el saldo pendiente.');
                }
                $pagoId = DB::table('pagos')->insertGetId(['cargo_id' => $id,'inscripcion_id' => $c->inscripcion_id,'folio' => 'P-'.$d['token_pago'],'concepto' => $c->concepto,'periodo' => $c->periodo,'importe' => $this->decimal($monto),'fecha_pago' => now(),'metodo_pago' => $d['metodo_pago'],'estatus' => 'Pagado','registrado_por' => $request->user()->id,'created_at' => now(),'updated_at' => now()]);
                \App\Services\Bitacora::registrar('pago.registrado', 'pagos', $pagoId, ['cargo_id' => $id,'importe' => $this->decimal($monto),'metodo' => $d['metodo_pago']]);
                return $pagoId;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $this->error('importe', 'Esta solicitud ya fue registrada. Consulta el historial.');
        }
        return redirect()->route('pagos.ficha', $pago)->with('exito', 'Pago registrado correctamente.');
    }

    public function cancelarPago(Request $request, int $id)
    {
        $d = $request->validate(['motivo_cancelacion' => 'required|string|min:5|max:255']);
        DB::transaction(function () use ($request, $id, $d) {
            $p = DB::table('pagos')->where('id', $id)->first();
            abort_unless($p, 404);
            // El mismo orden de bloqueo que al registrar un abono.
            $cargo = $p->cargo_id !== null ? DB::table('cargos_escolares')->where('id', $p->cargo_id)->lockForUpdate()->first() : null;
            $p = DB::table('pagos')->where('id', $id)->lockForUpdate()->first();
            abort_unless($p, 404);
            if ($p->estatus !== 'Pagado') {
                $this->error('motivo_cancelacion', 'Solo se cancela un pago registrado como Pagado.');
            }
            if ($p->cargo_id !== null && (!$cargo || (int)$cargo->inscripcion_id !== (int)$p->inscripcion_id)) {
                $this->error('motivo_cancelacion', 'El pago no coincide con su cargo. Solicita revisión administrativa.');
            }
            DB::table('pagos')->where('id', $id)->update($d + ['estatus' => 'Cancelado','cancelado_por' => $request->user()->id,'cancelado_at' => now(),'updated_at' => now()]);
            \App\Services\Bitacora::registrar('pago.cancelado', 'pagos', $id, ['cargo_id' => $p->cargo_id,'importe' => $p->importe]);
        }, 3);
        return back()->with('exito', 'Pago cancelado. El historial y el motivo se conservan.');
    }

    public function movimientos(Request $request)
    {
        $d = $request->validate(['buscar' => 'nullable|string|max:120','estatus' => 'nullable|in:Pagado,Cancelado','metodo' => 'nullable|in:Efectivo,Transferencia,Tarjeta','grado' => 'nullable|integer|between:1,6','grupo' => 'nullable|string|max:10','ciclo' => 'nullable|integer|exists:ciclos_escolares,id','mes' => 'nullable|date_format:Y-m','concepto' => 'nullable|string|max:50','desde' => 'nullable|date_format:Y-m-d','hasta' => 'nullable|date_format:Y-m-d']);
        if (!empty($d['desde']) && !empty($d['hasta']) && $d['desde'] > $d['hasta']) {
            $this->error('hasta', 'Rango de fechas inválido.');
        }
        $q = DB::table('pagos as p')->join('inscripciones as i', 'i.id', '=', 'p.inscripcion_id')->join('alumnos as a', 'a.id', '=', 'i.alumno_id')->join('grupos as g', 'g.id', '=', 'i.grupo_id')->select('p.*', 'a.matricula', 'a.nombres', 'a.apellido_paterno');
        if (!empty($d['buscar'])) {
            $b = $d['buscar'];
            $q->where(function ($w) use ($b) {
                $w->where('a.matricula', 'like', "%$b%")->orWhere('p.folio', 'like', "%$b%")->orWhere('p.concepto', 'like', "%$b%")->orWhere(function ($n) use ($b) {
                    foreach (preg_split('/\s+/u', trim($b), -1, PREG_SPLIT_NO_EMPTY) as $parte) {
                        $n->where(function ($p) use ($parte) {
                            $p->where('a.nombres', 'like', "%$parte%")->orWhere('a.apellido_paterno', 'like', "%$parte%")->orWhere('a.apellido_materno', 'like', "%$parte%");
                        });
                    }
                });
            });
        }
        foreach (['grado' => 'g.grado','grupo' => 'g.nombre_grupo','ciclo' => 'g.ciclo_escolar_id','mes' => 'p.periodo','concepto' => 'p.concepto'] as $campo => $columna) {
            if (isset($d[$campo])) {
                $q->where($columna, $d[$campo]);
            }
        }
        if (!empty($d['estatus'])) {
            $q->where('p.estatus', $d['estatus']);
        }
        if (!empty($d['metodo'])) {
            $q->where('p.metodo_pago', $d['metodo']);
        }
        if (!empty($d['desde'])) {
            $q->where('p.fecha_pago', '>=', \Illuminate\Support\Carbon::parse($d['desde'], 'America/Monterrey')->startOfDay()->setTimezone(config('app.timezone'))->toDateTimeString());
        }
        if (!empty($d['hasta'])) {
            $q->where('p.fecha_pago', '<', \Illuminate\Support\Carbon::parse($d['hasta'], 'America/Monterrey')->addDay()->startOfDay()->setTimezone(config('app.timezone'))->toDateTimeString());
        }
        $pagos = $q->orderByDesc('p.id')->paginate(15)->withQueryString();
        $grupos = DB::table('grupos')->distinct()->orderBy('nombre_grupo')->pluck('nombre_grupo');
        $ciclos = DB::table('ciclos_escolares')->orderByDesc('fecha_inicio')->get();
        $conceptos = DB::table('pagos')->distinct()->orderBy('concepto')->pluck('concepto');
        return response()->view('finanzas.movimientos', compact('pagos', 'grupos', 'ciclos', 'conceptos'))->header('Cache-Control', 'private, no-store');
    }

    public function fichaCargo(int $id)
    {
        $cargo = $this->consultaCargos()->where('c.id', $id)->first();
        abort_unless($cargo, 404);
        $opciones = new \Dompdf\Options();
        $opciones->setIsRemoteEnabled(false);
        $opciones->setIsPhpEnabled(false);
        $pdf = new \Dompdf\Dompdf($opciones);
        $pdf->loadHtml(view('finanzas.ficha', compact('cargo'))->render(), 'UTF-8');
        $pdf->setPaper('letter', 'portrait');
        $pdf->render();
        return response()->streamDownload(fn () => print($pdf->output()), 'cargo-'.$id.'.pdf', ['Content-Type' => 'application/pdf','Cache-Control' => 'private, no-store']);
    }

    public function exportar(Request $request)
    {
        $q = $this->filtros($request)->orderBy('c.id');
        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output','w');
            fwrite($out,"\xEF\xBB\xBF");
            fputcsv($out,['Matricula','Alumno','Concepto','Periodo','Vencimiento','Importe','Abonado','Saldo','Referencia'],',','"','');
            $seguro = fn ($v) => preg_match('/^[\x00-\x20]*[=+\-@]|^[\t\r\n]/u',(string)$v) ? "'".$v : (string)$v;
            foreach ($q->cursor() as $r) {
                fputcsv($out,[$seguro($r->matricula),$seguro($r->nombres.' '.$r->apellido_paterno.' '.$r->apellido_materno),$seguro($r->concepto),$r->periodo,$r->vence,$r->importe,$r->abonado,$r->saldo,$r->referencia],',','"','');
            }
            fclose($out);
        },'cargos-escolares.csv',['Content-Type' => 'text/csv; charset=UTF-8','Cache-Control' => 'private, no-store']);
    }
}
