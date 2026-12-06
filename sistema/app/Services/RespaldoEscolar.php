<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use RuntimeException;

class RespaldoEscolar
{
    public function ejecutar(): string
    {
        $cfg = DB::connection()->getConfig();
        if (!in_array($cfg['driver'] ?? null, ['mysql','mariadb'], true)) {
            throw new RuntimeException('El respaldo requiere MySQL o MariaDB.');
        }
        $dir = storage_path('app/private/respaldos');
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta privada.');
        }
        $lock = fopen($dir.DIRECTORY_SEPARATOR.'.backup.lock', 'c');
        if (!$lock) {
            throw new RuntimeException('No se pudo abrir el bloqueo de respaldo.');
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            throw new RuntimeException('Ya hay un respaldo en ejecución.');
        }
        $nombre = 'academico-'.now('America/Monterrey')->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql';
        $destino = $dir.DIRECTORY_SEPARATOR.$nombre;
        $tmp = $destino.'.partial';
        $opciones = null;
        try {
            $exe = config('respaldos.binario') ?: (PHP_OS_FAMILY === 'Windows' && is_file('C:/xampp/mysql/bin/mysqldump.exe') ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump');
            $opciones = tempnam($dir, 'mysql-');
            if ($opciones === false) {
                throw new RuntimeException('No se pudo preparar la conexión.');
            }
            chmod($opciones, 0600);
            $quote = static function ($v) {
                $v = (string)$v;
                if (preg_match('/[\r\n\x00]/', $v)) {
                    throw new RuntimeException('Configuración de conexión no admitida.');
                } return '"'.str_replace(['\\','"'], ['\\\\','\\"'], $v).'"';
            };
            $texto = "[client]\n";
            foreach (['host' => 'host','port' => 'port','username' => 'user','password' => 'password','unix_socket' => 'socket'] as $k => $op) {
                if (isset($cfg[$k]) && ($cfg[$k] !== '' || $k === 'password')) {
                    $texto .= $op.'='.$quote($cfg[$k])."\n";
                }
            }
            if (file_put_contents($opciones, $texto) === false) {
                throw new RuntimeException('No se pudo preparar la conexión.');
            }
            $db = $cfg['database'] ?? '';
            if (!is_string($db) || !preg_match('/^[A-Za-z0-9_\-]+$/D', $db)) {
                throw new RuntimeException('Nombre de base de datos no admitido.');
            }
            $p = new Process([$exe,'--defaults-file='.$opciones,'--single-transaction','--quick','--skip-lock-tables','--result-file='.$tmp,'--databases',$db]);
            $p->setTimeout(300);
            $p->run();
            clearstatcache(true, $tmp);
            if (!$p->isSuccessful() || !is_file($tmp) || filesize($tmp) < 100) {
                throw new RuntimeException('mysqldump no completó el respaldo. Comprueba el servicio y los permisos.');
            }
            if (!rename($tmp, $destino)) {
                throw new RuntimeException('No se pudo finalizar el respaldo.');
            }
            chmod($destino, 0600);
            Bitacora::registrar('respaldo.creado', 'respaldo', null, ['archivo' => $nombre,'bytes' => filesize($destino)]);
            return $nombre;
        } finally {
            if (is_string($opciones) && is_file($opciones)) {
                unlink($opciones);
            }
            if (is_file($tmp)) {
                unlink($tmp);
            }
            flock($lock,LOCK_UN);
            fclose($lock);
        }
    }
}
