<h1>{{ ['academico'=>'Informe académico','materias'=>'Mapa de materias','cuenta'=>'Estado de cuenta'][$tipo] }}</h1>
<p>{{ $escuela->nombre }} · Generado {{ now('America/Monterrey')->format('d/m/Y H:i') }}</p>
<p><strong>{{ $inscripcion->nombres }} {{ $inscripcion->apellido_paterno }} {{ $inscripcion->apellido_materno }}</strong><br>Matrícula: {{ $inscripcion->matricula }} · {{ $inscripcion->grado }}° {{ $inscripcion->nombre_grupo }} · {{ $inscripcion->ciclo }} · {{ $inscripcion->estatus }}</p>
@if($tipo==='academico' || $tipo==='materias')
<h2>Materias y docentes</h2><table><thead><tr><th>Clave</th><th>Materia</th><th>Docente</th></tr></thead><tbody>
@forelse($materias as $m)
<tr><td>{{ $m->clave }}</td><td>{{ $m->materia }}</td><td>{{ $m->docente ? $m->docente.' '.$m->apellidos : 'Sin asignar' }}</td></tr>
@empty
<tr><td colspan="3">Sin materias asignadas.</td></tr>
@endforelse
</tbody></table>
@if($tipo==='academico')
<h2>Calificaciones registradas</h2><p>Promedio de notas registradas: {{ $notas->isEmpty()?'Sin notas':number_format($notas->avg('calificacion'),2) }}. No equivale a una calificación final oficial. Las notas faltantes no cuentan como cero.</p>
<table><thead><tr><th>Materia</th><th>Periodo</th><th>Nota</th><th>Observaciones</th></tr></thead><tbody>
@forelse($notas as $n)
<tr><td>{{ $n->materia }}</td><td>{{ $n->periodo }}</td><td>{{ $n->calificacion }}</td><td>{{ $n->observaciones }}</td></tr>
@empty
<tr><td colspan="4">Sin calificaciones registradas.</td></tr>
@endforelse
</tbody></table>
@endif
@else
<h2>Cargos y abonos (MXN)</h2><p>Total asignado: ${{ number_format($cargos->sum('importe'),2) }} · Abonado a cargos: ${{ number_format($cargos->sum('abonado'),2) }} · Adeudo: ${{ number_format($cargos->where('saldo','>',0)->sum('saldo'),2) }}</p><table><thead><tr><th>Concepto / periodo</th><th>Vencimiento</th><th>Importe</th><th>Abonado</th><th>Saldo</th></tr></thead><tbody>
@forelse($cargos as $c)
<tr><td>{{ $c->concepto }} / {{ $c->periodo }}<br>{{ $c->referencia }}</td><td>{{ $c->vence }}</td><td>${{ number_format($c->importe,2) }}</td><td>${{ number_format($c->abonado,2) }}</td><td>${{ number_format($c->saldo,2) }}</td></tr>
@empty
<tr><td colspan="5">Sin cargos asignados.</td></tr>
@endforelse
</tbody></table>
<h2>Movimientos de pago</h2><p>Los cancelados no disminuyen el adeudo. Los pagos históricos sin cargo se muestran aparte del saldo de cargos.</p><table><thead><tr><th>Folio / fecha</th><th>Concepto</th><th>Importe</th><th>Estado</th></tr></thead><tbody>
@forelse($pagos as $p)
<tr><td>{{ $p->folio }}<br>{{ $p->fecha_pago }}</td><td>{{ $p->concepto }} / {{ $p->periodo }} @if(!$p->cargo_id) (histórico sin cargo) @endif</td><td>${{ number_format($p->importe,2) }}</td><td>{{ $p->estatus }}</td></tr>
@empty
<tr><td colspan="4">Sin movimientos.</td></tr>
@endforelse
</tbody></table>
@endif
<p>Documento informativo de uso autorizado. No sustituye una boleta oficial ni un comprobante fiscal.</p>
