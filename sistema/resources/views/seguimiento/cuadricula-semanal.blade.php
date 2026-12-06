            @if($conflictos)
                <p class="sa-notice sa-warning">Hay clases con horarios superpuestos. Se muestran sus intervalos exactos para no ocultar registros; consulta los intervalos con control escolar.</p>
            @endif
            @if($filas)
                <div class="so-table-wrap" tabindex="0" role="region" aria-label="Horario semanal desplazable">
                    <table class="so-week"><thead><tr><th scope="col">Hora</th>
                        @foreach($dias as $dia)
                            <th scope="col">{{ $dia }}</th>
                        @endforeach
                    </tr></thead><tbody>
                    @foreach($filas as $fila)
                        <tr><th scope="row">{{ $fila['inicio'] }}<br>{{ $fila['fin'] }}</th>
                            @foreach($dias as $id=>$dia)
                                @if(isset($fila['celdas'][$id]))
                                    @php($celda=$fila['celdas'][$id])
                                    <td rowspan="{{ $celda['span'] }}">
                                        @foreach($celda['clases'] as $h)
                                            <div class="so-class so-tone-{{ (int)$h->grupo_materia_id % 5 }}">
                                                <strong>{{ $h->materia }}</strong>
                                                <span>{{ trim(($h->docente??'').' '.($h->apellidos??'')) ?: 'Sin docente' }}</span>
                                                @if($mostrarGrupo ?? false)
                                                    <small>Grupo {{ $h->grado }}° {{ $h->nombre_grupo }} · {{ $h->ciclo }}</small>
                                                @endif
                                                @if($h->aula)
                                                    <small>{{ $h->aula }}</small>
                                                @endif
                                            </div>
                                        @endforeach
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody></table>
                </div>
            @else
                <p class="so-empty">No hay clases registradas para esta selección.</p>
            @endif
