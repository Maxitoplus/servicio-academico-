<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Ficha de pago - {{ $pago->folio }}</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
            color: #123b50;
        }

        .acciones {
            max-width: 720px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            background: #0e7490;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .secundario {
            background: #475569;
        }

        .ficha {
            max-width: 720px;
            margin: auto;
            background: white;
            padding: 35px;
            border: 1px solid #dbe3e8;
            border-radius: 14px;
        }

        .encabezado {
            padding-bottom: 20px;
            border-bottom: 2px solid #0e7490;
        }

        h1 {
            font-size: 25px;
            margin-bottom: 8px;
        }

        .subtitulo {
            color: #64748b;
            font-size: 14px;
        }

        .fila {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 14px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .fila strong {
            text-align: right;
        }

        .monto {
            margin-top: 24px;
            padding: 22px;
            background: #eef7fa;
            border-radius: 10px;
            text-align: center;
        }

        .monto b {
            display: block;
            margin-top: 10px;
            font-size: 34px;
            color: #0e7490;
        }

        .referencia {
            margin-top: 25px;
            padding: 18px;
            border: 1px dashed #94a3b8;
            text-align: center;
        }

        .referencia b {
            display: block;
            margin-top: 8px;
            font-size: 19px;
        }

        .nota {
            margin-top: 25px;
            font-size: 12px;
            color: #64748b;
            text-align: center;
        }

        .alerta {
            padding: 15px;
            margin: 20px 0;
            background: #fee2e2;
            color: #991b1b;
            font-weight: bold;
            text-align: center;
        }

        @media print {

            .noprint {
                display: none !important;
            }

            body {
                background: white;
                padding: 0;
            }

            .ficha {
                border: none;
                border-radius: 0;
                max-width: 100%;
            }

            @page {
                margin: 15mm;
            }

        }

    </style>

</head>

<body>

    @php
        $alumno = $pago->inscripcion?->alumno;
        $grupo = $pago->inscripcion?->grupo;
    @endphp

    <div class="acciones noprint">

        <a href="{{ route('pagos') }}" class="btn secundario">
            Volver a pagos
        </a>

        <a href="{{ route('pagos.pdf', $pago) }}" class="btn">
            Descargar PDF
        </a>

        <button onclick="window.print()" class="btn">
            Imprimir / Guardar PDF
        </button>

    </div>

    <section class="ficha">

        <header class="encabezado">

            <strong>Servicio Academico</strong>

            <h1>Ficha individual de movimiento</h1>

            <span class="subtitulo">
                Control de pagos y finanzas
            </span>

        </header>

        @if(strtolower($pago->estatus) === 'cancelado')
            <div class="alerta">
                MOVIMIENTO CANCELADO
            </div>
        @endif

        <div class="fila">
            <span>Folio</span>
            <strong>{{ $pago->folio }}</strong>
        </div>

        <div class="fila">
            <span>Alumno</span>

            <strong>
                {{ $alumno?->nombres }}
                {{ $alumno?->apellido_paterno }}
                {{ $alumno?->apellido_materno }}
            </strong>
        </div>

        <div class="fila">
            <span>Matricula</span>
            <strong>{{ $alumno?->matricula ?? 'No disponible' }}</strong>
        </div>

        <div class="fila">
            <span>Grado y grupo</span>

            <strong>
                {{ $grupo?->grado ?? '-' }}
                {{ $grupo?->nombre_grupo ?? '-' }}
            </strong>
        </div>

        <div class="fila">
            <span>Concepto</span>
            <strong>{{ $pago->concepto }}</strong>
        </div>

        <div class="fila">
            <span>Periodo</span>
            <strong>{{ $pago->periodo ?? 'No aplica' }}</strong>
        </div>

        <div class="fila">
            <span>Fecha de pago registrada</span>

            <strong>
                {{ \Illuminate\Support\Carbon::parse($pago->fecha_pago)->format('d/m/Y H:i') }}
            </strong>
        </div>

        <div class="fila">
            <span>Metodo de pago</span>
            <strong>{{ $pago->metodo_pago }}</strong>
        </div>

        <div class="fila">
            <span>Estatus</span>
            <strong>{{ $pago->estatus }}</strong>
        </div>

        <div class="fila">
            <span>Registrado por</span>
            <strong>{{ $pago->cajero?->name ?? 'No disponible' }}</strong>
        </div>

        @if($pago->motivo_cancelacion)

            <div class="fila">
                <span>Motivo de cancelacion</span>
                <strong>{{ $pago->motivo_cancelacion }}</strong>
            </div>

        @endif

        <div class="monto">

            <span>Importe registrado</span>

            <b>
                ${{ number_format($pago->importe, 2) }} MXN
            </b>

        </div>

        <div class="referencia">

            Referencia interna del movimiento

            <b>{{ $pago->folio }}</b>

        </div>

        <p class="nota">
            Documento generado por el Sistema de Gestion Escolar.
            No constituye una referencia bancaria ni una orden de pago.
        </p>

    </section>

</body>

</html>