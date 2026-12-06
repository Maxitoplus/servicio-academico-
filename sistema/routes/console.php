<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('escuela:respaldo', function () {
    try {
        $archivo = app(\App\Services\RespaldoEscolar::class)->ejecutar();
        $this->info('Respaldo creado: '.$archivo);
        return 0;
    } catch (\Throwable $e) {
        $this->error('No se pudo completar el respaldo. Revisa MariaDB, mysqldump y permisos de almacenamiento.');
        return 1;
    }
})->purpose('Crear copia privada de la base de datos escolar');

\Illuminate\Support\Facades\Schedule::command('escuela:respaldo')->dailyAt('03:00')->timezone('America/Monterrey')->withoutOverlapping();


Artisan::command('escuela:privatizar-expedientes', function () {
    $origen = storage_path('app/public/alumnos');
    $destino = storage_path('app/private/alumnos');
    $cantidad = 0;
    try {
        if (is_link($origen) || is_link($destino)) {
            throw new \RuntimeException('Directorio enlazado inesperado.');
        }
        if (is_dir($origen)) {
            $archivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($origen, \FilesystemIterator::SKIP_DOTS));
            foreach ($archivos as $archivo) {
                if ($archivo->isLink() || !$archivo->isFile()) {
                    throw new \RuntimeException('Archivo no regular en expedientes.');
                }
                $src = $archivo->getPathname();
                $rel = substr($src, strlen($origen) + 1);
                $dst = $destino.DIRECTORY_SEPARATOR.$rel;
                if (!is_dir(dirname($dst)) && !mkdir(dirname($dst), 0700, true) && !is_dir(dirname($dst))) {
                    throw new \RuntimeException('No se pudo crear directorio privado.');
                }
                if (is_link($dst)) {
                    throw new \RuntimeException('Archivo privado enlazado inesperado.');
                }
                if (!is_file($dst)) {
                    // Copia temporal: nunca retirar el original si la copia no está verificada.
                    $tmp = $dst.'.partial-'.bin2hex(random_bytes(6));
                    try {
                        if (!copy($src, $tmp) || hash_file('sha256', $src) !== hash_file('sha256', $tmp) || !rename($tmp, $dst)) {
                            throw new \RuntimeException('No se pudo verificar la copia privada.');
                        }
                    } finally {
                        if (is_file($tmp)) {
                            unlink($tmp);
                        }
                    }
                }
                if (hash_file('sha256', $src) !== hash_file('sha256', $dst) || !unlink($src)) {
                    throw new \RuntimeException('Conflicto o error retirando el archivo público.');
                }
                $cantidad++;
            }
        }
        $faltantes = 0;
        foreach (\App\Models\Alumno::query()->select('id', 'foto_path', 'documento_path')->cursor() as $a) {
            foreach ([$a->foto_path,$a->documento_path] as $path) {
                if ($path && !\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
                    $faltantes++;
                }
            }
        }
        if ($faltantes) {
            $this->warn('Referencias sin archivo privado: '.$faltantes.'. Revisa respaldos; no se alteraron registros.');
        }
        // Un directorio público distinto al enlace habitual requiere revisión manual.
        $publicado = public_path('storage/alumnos');
        if (is_dir($publicado)) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($publicado, \FilesystemIterator::SKIP_DOTS)) as $resto) {
                if ($resto->isFile() || $resto->isLink()) {
                    throw new \RuntimeException('Aún hay expedientes accesibles en public/storage/alumnos.');
                }
            }
        }
        $this->info('Archivos retirados del disco público: '.$cantidad);
        return 0;
    } catch (\Throwable $e) {
        $this->error($e->getMessage());
        return 1;
    }
})->purpose('Trasladar expedientes escolares al disco privado sin cambiar sus referencias');

Artisan::command('escuela:verificar-finanzas', function () {
    $db = \Illuminate\Support\Facades\DB::class;
    $resultados = [
        'Importes de cargo no positivos' => $db::table('cargos_escolares')->where('importe', '<=', 0)->count(),
        'Importes de pago no positivos' => $db::table('pagos')->where('importe', '<=', 0)->count(),
        'Pagos asociados a otra inscripción' => $db::table('pagos as p')->join('cargos_escolares as c', 'c.id', '=', 'p.cargo_id')->whereColumn('p.inscripcion_id', '<>', 'c.inscripcion_id')->count(),
        'Estados inesperados en pagos vinculados' => $db::table('pagos')->whereNotNull('cargo_id')->whereNotIn('estatus', ['Pagado','Cancelado'])->count(),
        'Cancelaciones vinculadas sin datos de auditoría' => $db::table('pagos')->whereNotNull('cargo_id')->where('estatus', 'Cancelado')->where(function ($q) {
            $q->whereNull('cancelado_por')->orWhereNull('cancelado_at')->orWhereNull('motivo_cancelacion')->orWhere('motivo_cancelacion', '');
        })->count(),
        'Cargos con sobrepago' => $db::table('cargos_escolares as c')->joinSub($db::table('pagos')->where('estatus', 'Pagado')->whereNotNull('cargo_id')->groupBy('cargo_id')->selectRaw('cargo_id,SUM(importe) as total'), 'p', 'p.cargo_id', '=', 'c.id')->whereColumn('p.total', '>', 'c.importe')->count(),
    ];
    $this->table(['Comprobación','Incidencias'], collect($resultados)->map(fn ($n, $k) => [$k,$n])->values()->all());
    $this->line('Pagos históricos sin cargo (informativo): '.$db::table('pagos')->whereNull('cargo_id')->count());
    if (array_sum($resultados) > 0) {
        $this->error('Hay incidencias. No se modificó ningún dato. Requieren conciliación.');
        return 1;
    }
    $this->info('Comprobaciones de integridad financiera sin incidencias.');
    return 0;
})->purpose('Comprobar integridad financiera sin modificar datos');

Artisan::command('escuela:verificar-escolar', function () {
    $db = \Illuminate\Support\Facades\DB::class;
    $hoy = \App\Services\ReglasEscolares::hoy();
    $vencidos = $db::table('ciclos_escolares')->where('activo', true)->where('fecha_fin', '<', $hoy)->get(['id','nombre','fecha_fin']);
    $grupos = $db::table('grupos')->where(function ($q) {
        $q->whereNull('capacidad')->orWhere('capacidad', '>', 45)->orWhere('capacidad', '<', 1);
    })->get(['id','grado','nombre_grupo','capacidad']);
    $ocupacion = $db::table('inscripciones')->where('estatus', 'Activa')->groupBy('grupo_id')->selectRaw('grupo_id, COUNT(*) AS total');
    $excesos = $db::table('grupos as g')->joinSub($ocupacion, 'o', 'o.grupo_id', '=', 'g.id')->where(function ($q) {
        $q->where('o.total', '>', 45)->orWhereColumn('o.total', '>', 'g.capacidad');
    })->get(['g.id','g.grado','g.nombre_grupo','g.capacidad','o.total']);
    $fechas = $db::table('ciclos_escolares')->whereColumn('fecha_fin', '<=', 'fecha_inicio')->count();
    $duplicadas = $db::query()->fromSub($db::table('inscripciones as i')->join('grupos as g', 'g.id', '=', 'i.grupo_id')->where('i.estatus', 'Activa')->groupBy('i.alumno_id', 'g.ciclo_escolar_id')->selectRaw('i.alumno_id, g.ciclo_escolar_id, COUNT(*) AS total')->havingRaw('COUNT(*) > 1'), 'duplicadas')->count();
    $notasInvalidas = $db::table('calificaciones as n')->join('inscripciones as i', 'i.id', '=', 'n.inscripcion_id')->join('grupo_materias as gm', 'gm.id', '=', 'n.grupo_materia_id')->where(function ($q) {
        $q->whereColumn('i.grupo_id', '<>', 'gm.grupo_id')->orWhere('n.calificacion', '<', 0)->orWhere('n.calificacion', '>', 10);
    })->count();
    $sinPrincipal = $db::table('alumnos as a')->where('a.estatus', 'Activo')->whereExists(fn ($q) => $q->selectRaw('1')->from('inscripciones as i')->whereColumn('i.alumno_id', 'a.id')->where('i.estatus', 'Activa'))->whereNotExists(fn ($q) => $q->selectRaw('1')->from('alumno_tutor as t')->whereColumn('t.alumno_id', 'a.id')->where('t.es_principal', true))->count();
    $this->table(['Comprobación','Incidencias'], [
        ['Ciclos vencidos marcados activos', $vencidos->count()],
        ['Grupos con capacidad antigua inválida o vacía', $grupos->count()],
        ['Grupos con inscripciones sobre el límite', $excesos->count()],
        ['Ciclos con rango de fechas inválido', $fechas],
        ['Inscripciones activas duplicadas por alumno y ciclo', $duplicadas],
        ['Calificaciones fuera del rango o grupo incorrecto', $notasInvalidas],
    ]);
    $this->line('Alumnos inscritos sin contacto principal (informativo): '.$sinPrincipal);
    foreach ($vencidos as $c) {
        $this->warn('Ciclo #'.$c->id.' ('.$c->nombre.') vencido el '.$c->fecha_fin.'. Desactívalo desde Catálogos si corresponde.');
    }
    foreach ($grupos as $g) {
        $this->warn('Grupo #'.$g->id.' ('.$g->grado.$g->nombre_grupo.'): capacidad almacenada '.($g->capacidad ?? 'vacía').'. Editar a un valor de 1 a 45 si su ocupación lo permite.');
    }
    foreach ($excesos as $g) {
        $this->warn('Grupo #'.$g->id.': '.$g->total.' inscripciones activas. Requiere revisión manual sin borrar historial.');
    }
    if ($vencidos->isNotEmpty() || $grupos->isNotEmpty() || $excesos->isNotEmpty() || $fechas || $duplicadas || $notasInvalidas) {
        $this->warn('No se modificó ningún registro. Los límites nuevos ya se aplican a las operaciones del sistema.');
        return 1;
    }
    $this->info('Comprobaciones escolares sin incidencias.');
    return 0;
})->purpose('Detectar inconsistencias escolares sin modificar datos');
