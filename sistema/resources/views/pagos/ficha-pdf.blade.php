<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 13px; color:#1f2937; }
  .box { border:2px dashed #94a3b8; padding:22px; }
  h2 { margin:0 0 4px; font-size:17px; }
  table { width:100%; border-collapse:collapse; margin-top:14px; }
  td { padding:7px; border:1px solid #cbd5e1; }
  td:first-child { background:#f1f5f9; width:32%; font-weight:bold; }
  .monto { font-size:20px; font-weight:bold; color:#123b50; }
  .cancelado { color:#b91c1c; font-weight:bold; margin-top:10px; }
</style></head>
<body>
<div class="box">
    <h2>UNIVERSIDAD TECNOLÓGICA DE TORREÓN</h2>
    <div>Ficha de Pago · <strong>Folio: {{ $pago->folio }}</strong></div>

    @if($pago->estatus === 'Cancelado')
        <div class="cancelado">PAGO CANCELADO: {{ $pago->motivo_cancelacion }}</div>
    @endif

    <table>
        <tr><td>Alumno</td><td>{{ $pago->inscripcion->alumno->nombres }} {{ $pago->inscripcion->alumno->apellido_paterno }} {{ $pago->inscripcion->alumno->apellido_materno }}</td></tr>
        <tr><td>Matrícula</td><td>{{ $pago->inscripcion->alumno->matricula }}</td></tr>
        <tr><td>Grupo</td><td>{{ $pago->inscripcion->grupo->etiqueta }}</td></tr>
        <tr><td>Concepto</td><td>{{ $pago->concepto }} {{ $pago->periodo }}</td></tr>
        <tr><td>Método de pago</td><td>{{ $pago->metodo_pago }}</td></tr>
        <tr><td>Fecha</td><td>{{ $pago->fecha_pago->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Registró</td><td>{{ $pago->cajero->name }}</td></tr>
        <tr><td>Importe</td><td class="monto">${{ number_format($pago->importe, 2) }} MXN</td></tr>
    </table>
</div>
</body></html>