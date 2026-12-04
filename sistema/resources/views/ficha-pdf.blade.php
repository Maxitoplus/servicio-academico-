<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha {{ $pago->folio }}</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #123b50;
            font-size: 12px;
            margin: 30px;
        }

        .encabezado {
            background: #123b50;
            color: white;
            padding: 24px;
        }

        h1 {
            font-size: 23px;
            margin: 8px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
        }

        td {
            border-bottom: 1px solid #dbe3e8;
            padding: 13px 8px;
        }

        .etiqueta {
            width: 38%;
            color: #64748b;
        }

        .monto {
            background: #eef7fa;
            text-align: center;
            padding: 24px;
            margin-top: 25px;
        }

        .importe {
            font-size: 30px;
            font-weight: bold;
            color: #0e7490;
        }

        .referencia {
            border: 1px dashed #94a3b8;
            text-align: center;
            padding: 20px;
            margin-top: 20px;
        }

        .alerta {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            margin-top: 15px;
            text-align: center;
            font-weight: bold;
        }

        .pie {
            font-size: 10px;
            color: #64748b;
            text-align: center;
            margin-top: 28px;
        }
    </style>
</head>

<body>

    @php
        $alumno = $pago->inscripcion?->alumno;
        $grupo = $pago->inscripcion?->grupo;
    @endphp

    <div class="encabezado">
        SERVICIO ACADÉMICO
        <h1>Ficha individual de movimiento</h1>
        Sistema de Gestión Escolar
    </div>

    @if(strtolower($pago->estatus) === 'cancelado')
        <div class="alerta">
            MOVIMIENTO CANCELADO
        </div>
    @endif

    <table>

        <tr>
            <td class="etiqueta">Folio</td>
            <td><strong>{{ $pago->folio }}</strong></td>
        </tr>

        <tr>
            <td class="etiqueta">Alumno</td>
            <td>
                {{ $alumno?->nombres }}
                {{ $alumno?->apellido_paterno }}
                {{ $alumno?->apellido_materno }}
            </td>
        </tr>

        <tr>
            <td class="etiqueta">Matrícula</td>
            <td>{{ $alumno?->matricula }}</td>
        </tr>

        <tr>
            <td class="etiqueta">Grado y grupo</td>
            <td>
                {{ $grupo?->grado }}
                {{ $grupo?->nombre_grupo }}
            </td>
        </tr>

        <tr>
            <td class="etiqueta">Concepto</td>
            <td>{{ $pago->concepto }}</td>
        </tr>

        <tr>
            <td class="etiqueta">Periodo</td>
            <td>{{ $pago->periodo ?? 'No aplica' }}</td>
        </tr>

        <tr>
            <td class="etiqueta">Fecha de pago</td>
            <td>
                {{ \Illuminate\Support\Carbon::parse($pago->fecha_pago)->format('d/m/Y H:i') }}
            </td>
        </tr>

        <tr>
            <td class="etiqueta">Método de pago</td>
            <td>{{ $pago->metodo_pago }}</td>
        </tr>

        <tr>
            <td class="etiqueta">Estatus</td>
            <td>{{ $pago->estatus }}</td>
        </tr>

        <tr>
            <td class="etiqueta">Registrado por</td>
            <td>{{ $pago->cajero?->name }}</td>
        </tr>

        @if($pago->motivo_cancelacion)
            <tr>
                <td class="etiqueta">Motivo de cancelación</td>
                <td>{{ $pago->motivo_cancelacion }}</td>
            </tr>
        @endif

    </table>

    <div class="monto">
        Importe registrado
        <div class="importe">
            ${{ number_format($pago->importe, 2) }} MXN
        </div>
    </div>

    <div class="referencia">
        Referencia interna del movimiento
        <h2>{{ $pago->folio }}</h2>
    </div>

    <div class="pie">
        Documento generado por el Sistema de Gestión Escolar.
        No constituye una referencia bancaria ni una orden de pago.
    </div>

</body>
</html>