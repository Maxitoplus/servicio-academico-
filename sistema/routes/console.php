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
