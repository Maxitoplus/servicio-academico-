@if(auth()->user()->tieneRol('administrador') && $p->estatus==='Pagado')
<details class="fin-filter"><summary>Cancelar pago</summary><form method="POST" action="{{ route('finanzas.pagos.cancelar',$p->id) }}" data-confirm="¿Cancelar este pago? Se conservará el historial.">@csrf @method('PATCH')<div class="fin-field"><label for="motivo-{{ $p->id }}">Motivo de cancelación</label><textarea id="motivo-{{ $p->id }}" name="motivo_cancelacion" minlength="5" maxlength="255" rows="2" required></textarea><button class="btn s" type="submit">Confirmar cancelación</button></div></form></details>
@endif
