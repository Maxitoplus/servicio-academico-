<?php

namespace App\Http\Controllers;

use App\Models\Tutor;
use App\Models\Pago;
use Illuminate\Http\Request;

class TutorController extends Controller
{
    public function index(Request $request)
    {
        $tutor = Tutor::where('user_id', $request->user()->id)
            ->first();

        $alumnos = $tutor
            ? $tutor->alumnos()
                ->with(['inscripciones.grupo', 'inscripciones.pagos'])
                ->orderBy('nombres')
                ->get()
            : collect();

        return response()
            ->view('tutor', compact('tutor', 'alumnos'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function descargarPdf(
        Request $request,
        int $pago,
        PagoController $controlador
    ) {
        $movimiento = Pago::whereHas(
            'inscripcion.alumno.tutores',
            function ($query) use ($request) {
                $query->where(
                    'tutores.user_id',
                    $request->user()->id
                );
            }
        )->findOrFail($pago);

        return $controlador->descargarPdf($movimiento);
    }
}
