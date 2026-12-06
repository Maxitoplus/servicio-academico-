<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use Illuminate\Http\Request;

class PagoController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => 'nullable|string|max:120',
            'estatus' => 'nullable|string|max:20',
        ]);

        $query = Pago::with([
            'inscripcion.alumno',
            'inscripcion.grupo',
            'cajero'
        ]);

        if (!empty($filtros['buscar'])) {

            $buscar = trim($filtros['buscar']);

            $palabras = preg_split(
                '/\s+/u',
                $buscar,
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            $query->where(function ($q) use ($buscar, $palabras) {

                $q->where('folio', 'like', "%{$buscar}%")
                    ->orWhere('concepto', 'like', "%{$buscar}%")
                    ->orWhereHas('inscripcion.alumno', function ($alumno) use ($buscar, $palabras) {

                        $alumno->where(function ($datos) use ($buscar, $palabras) {

                            $datos->where('matricula', 'like', "%{$buscar}%")
                                ->orWhere(function ($nombre) use ($palabras) {

                                    foreach ($palabras as $palabra) {

                                        $nombre->where(function ($parte) use ($palabra) {

                                            $parte->where('nombres', 'like', "%{$palabra}%")
                                                ->orWhere('apellido_paterno', 'like', "%{$palabra}%")
                                                ->orWhere('apellido_materno', 'like', "%{$palabra}%");
                                        });
                                    }
                                });
                        });
                    });
            });
        }

        if (!empty($filtros['estatus'])) {
            $query->where('estatus', $filtros['estatus']);
        }

        $pagos = $query
            ->orderByDesc('fecha_pago')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $totalPagos = Pago::count();

        $totalRecaudado = Pago::where(
            'estatus',
            'Pagado'
        )->sum('importe');

        $totalCancelados = Pago::where(
            'estatus',
            'Cancelado'
        )->count();

        $estatusDisponibles = Pago::query()
            ->select('estatus')
            ->distinct()
            ->orderBy('estatus')
            ->pluck('estatus');

        return view('pagos', compact(
            'pagos',
            'totalPagos',
            'totalRecaudado',
            'totalCancelados',
            'estatusDisponibles'
        ));
    }

    public function descargarPdf(Pago $pago)
    {
        $pago->load([
            'inscripcion.alumno',
            'inscripcion.grupo',
            'cajero'
        ]);

        $opciones = new \Dompdf\Options();

        $opciones->setIsRemoteEnabled(false);
        $opciones->setIsPhpEnabled(false);
        $pdf = new \Dompdf\Dompdf($opciones);

        $pdf->loadHtml(
            view('ficha-pdf', compact('pago'))->render(),
            'UTF-8'
        );

        $pdf->setPaper('letter', 'portrait');
        $pdf->render();

        return response()->streamDownload(
            function () use ($pdf) {
                echo $pdf->output();
            },
            'ficha-'.$pago->id.'.pdf',
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store'
            ]
        );
    }

    public function ficha(Pago $pago)
    {
        $pago->load([
            'inscripcion.alumno',
            'inscripcion.grupo',
            'cajero'
        ]);

        return view('ficha', compact('pago'));
    }
}
