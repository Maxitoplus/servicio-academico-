<?php

namespace App\Http\Controllers;

use App\Models\{Alumno, Adeudo, Pago};
use App\Services\FolioPago;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CobroController extends Controller
{
    // 1. Buscar alumno
    public function index(Request $request)
    {
        $alumnos = collect();
        if ($request->filled('buscar')) {
            $t = $request->buscar;
            $alumnos = Alumno::where('estatus', 'Activo')
                ->where(fn ($q) => $q->where('matricula', 'like', "%{$t}%")
                    ->orWhere('nombres', 'like', "%{$t}%")
                    ->orWhere('apellido_paterno', 'like', "%{$t}%"))
                ->orderBy('apellido_paterno')->limit(15)->get();
        }
        return view('pagos', compact('alumnos'));
    }

    // 2. Ver adeudos / pendientes
    public function show(Alumno $alumno)
    {
        $adeudos = Adeudo::with('inscripcion.grupo')
            ->whereHas('inscripcion', fn ($q) => $q->where('alumno_id', $alumno->id))
            ->where('estatus', 'Pendiente')->orderBy('fecha_vencimiento')->get();

        $pagos = Pago::with('inscripcion')
            ->whereHas('inscripcion', fn ($q) => $q->where('alumno_id', $alumno->id))
            ->latest('fecha_pago')->limit(10)->get();

        return view('pagos', ['alumnos' => collect(), 'alumno' => $alumno, 'adeudos' => $adeudos, 'pagos' => $pagos]);
    }

    // 3. Registrar pago (transacción)
    public function store(Request $request, Alumno $alumno)
    {
        $data = $request->validate([
            'adeudo_id' => ['required', 'exists:adeudos,id'],
            'metodo_pago' => ['required', 'in:Efectivo,Transferencia,Tarjeta'],
        ]);

        $pago = DB::transaction(function () use ($data, $alumno, $request) {
            $adeudo = Adeudo::with('inscripcion')->whereKey($data['adeudo_id'])->lockForUpdate()->firstOrFail();

            abort_unless($adeudo->inscripcion->alumno_id === $alumno->id, 404);

            if ($adeudo->estatus !== 'Pendiente') {
                throw ValidationException::withMessages(['adeudo_id' => 'Este adeudo ya no está pendiente.']);
            }

            $pago = Pago::create([
                'inscripcion_id' => $adeudo->inscripcion_id,
                'adeudo_id' => $adeudo->id,
                'folio' => FolioPago::siguiente(),
                'concepto' => $adeudo->concepto,
                'periodo' => $adeudo->periodo,
                'importe' => $adeudo->importe,
                'fecha_pago' => now(),
                'metodo_pago' => $data['metodo_pago'],
                'estatus' => Pago::PAGADO,
                'registrado_por' => $request->user()->id,
            ]);

            $adeudo->update(['estatus' => 'Pagado']);
            return $pago;
        });

        return redirect()->route('pagos.alumno', $alumno)
            ->with('exito', "Pago registrado. Folio {$pago->folio}.")
            ->with('ficha_url', route('pagos.ficha', $pago));
    }

    // 4. Ficha de pago (PDF)
    public function ficha(Pago $pago)
    {
        $pago->load('inscripcion.alumno', 'inscripcion.grupo', 'cajero');
        return Pdf::loadView('pagos.ficha-pdf', compact('pago'))->stream("ficha-{$pago->folio}.pdf");
    }

    // Cancelación (solo administrador)
    public function cancelar(Request $request, Pago $pago)
    {
        $data = $request->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);

        try {
            $pago->cancelar($data['motivo'], $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['motivo' => $e->getMessage()]);
        }
        return back()->with('exito', "Pago {$pago->folio} cancelado.");
    }
}