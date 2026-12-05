<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('escuela:respaldo', function () {
    try {
        $archivo=app(\App\Services\RespaldoEscolar::class)->ejecutar();
        $this->info('Respaldo creado: '.$archivo);
        return 0;
    } catch (\Throwable $e) {
        $this->error('No se pudo completar el respaldo. Revisa MariaDB, mysqldump y permisos de almacenamiento.');
        return 1;
    }
})->purpose('Crear copia privada de la base de datos escolar');

\Illuminate\Support\Facades\Schedule::command('escuela:respaldo')->dailyAt('03:00')->timezone('America/Monterrey')->withoutOverlapping();


Artisan::command('escuela:privatizar-expedientes', function () {
    $origen=storage_path('app/public/alumnos');
    $destino=storage_path('app/private/alumnos');
    $cantidad=0;
    try {
        if (is_link($origen) || is_link($destino)) throw new \RuntimeException('Directorio enlazado inesperado.');
        if (is_dir($origen)) {
            $archivos=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($origen,\FilesystemIterator::SKIP_DOTS));
            foreach ($archivos as $archivo) {
                if ($archivo->isLink() || !$archivo->isFile()) throw new \RuntimeException('Archivo no regular en expedientes.');
                $src=$archivo->getPathname();
                $rel=substr($src,strlen($origen)+1);
                $dst=$destino.DIRECTORY_SEPARATOR.$rel;
                if (!is_dir(dirname($dst)) && !mkdir(dirname($dst),0700,true) && !is_dir(dirname($dst))) throw new \RuntimeException('No se pudo crear directorio privado.');
                if (is_link($dst)) throw new \RuntimeException('Archivo privado enlazado inesperado.');
                if (!is_file($dst)) {
                    // Copia temporal: nunca retirar el original si la copia no está verificada.
                    $tmp=$dst.'.partial-'.bin2hex(random_bytes(6));
                    try {
                        if (!copy($src,$tmp) || hash_file('sha256',$src)!==hash_file('sha256',$tmp) || !rename($tmp,$dst)) throw new \RuntimeException('No se pudo verificar la copia privada.');
                    } finally { if (is_file($tmp)) unlink($tmp); }
                }
                if (hash_file('sha256',$src)!==hash_file('sha256',$dst) || !unlink($src)) throw new \RuntimeException('Conflicto o error retirando el archivo público.');
                $cantidad++;
            }
        }
        $faltantes=0;
        foreach (\App\Models\Alumno::query()->select('id','foto_path','documento_path')->cursor() as $a) {
            foreach ([$a->foto_path,$a->documento_path] as $path) {
                if ($path && !\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) $faltantes++;
            }
        }
        if ($faltantes) $this->warn('Referencias sin archivo privado: '.$faltantes.'. Revisa respaldos; no se alteraron registros.');
        // Un directorio público distinto al enlace habitual requiere revisión manual.
        $publicado=public_path('storage/alumnos');
        if (is_dir($publicado)) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($publicado,\FilesystemIterator::SKIP_DOTS)) as $resto) {
                if ($resto->isFile() || $resto->isLink()) throw new \RuntimeException('Aún hay expedientes accesibles en public/storage/alumnos.');
            }
        }
        $this->info('Archivos retirados del disco público: '.$cantidad);
        return 0;
    } catch (\Throwable $e) {
        $this->error($e->getMessage());
        return 1;
    }
})->purpose('Trasladar expedientes escolares al disco privado sin cambiar sus referencias');
