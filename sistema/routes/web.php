<?php

use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PagoController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

// Configuración inicial del 2FA
Route::middleware([
    'auth',
    EnsureActiveUser::class,
    'password.confirm',
])->group(function () {

    Route::get('/configurar-2fa', function () {
        return view('auth.two-factor-setup');
    })->name('two-factor.setup');

});

// Rutas protegidas
Route::middleware([
    'auth',
    EnsureActiveUser::class,
    EnsureTwoFactorEnabled::class,
])->group(function () {

    Route::get('/', [DashboardController::class, 'index'])
        ->name('home');

    // Rutas CRUD Alumnos con subida de archivos (SCRUM-22)
    Route::get('/alumnos', [AlumnoController::class, 'index'])
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('alumnos');

    Route::post('/alumnos', [AlumnoController::class, 'store'])
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('alumnos.store');

    Route::get('/alumnos/{alumno}/editar', [AlumnoController::class, 'edit'])
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('alumnos.edit');

    Route::put('/alumnos/{alumno}', [AlumnoController::class, 'update'])
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('alumnos.update');

    Route::patch('/alumnos/{alumno}/baja', [AlumnoController::class, 'bajaLogica'])
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('alumnos.baja');

    Route::view('/docentes', 'docentes')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('docentes');

    Route::view('/grupos', 'grupos')
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('grupos');

    Route::view('/materias', 'materias')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('materias');

    Route::get('/pagos', [PagoController::class, 'index'])
        ->middleware(RoleMiddleware::class.':administrador,cajero')
        ->name('pagos');

    Route::get('/pagos/ficha', fn () => redirect()->route('pagos'))
        ->middleware(RoleMiddleware::class.':administrador,cajero')
        ->name('ficha');

    Route::get('/pagos/ficha/{pago}', [PagoController::class, 'ficha'])
        ->middleware(RoleMiddleware::class.':administrador,cajero')
        ->name('pagos.ficha');

    Route::get('/pagos/ficha/{pago}/pdf', [PagoController::class, 'descargarPdf'])
        ->middleware(RoleMiddleware::class.':administrador,cajero')
        ->name('pagos.pdf');

    Route::get('/tutor', [\App\Http\Controllers\TutorController::class, 'index'])
        ->middleware(RoleMiddleware::class.':tutor')
        ->name('tutor.index');

    Route::get('/tutor/pagos/{pago}/pdf', [\App\Http\Controllers\TutorController::class, 'descargarPdf'])
        ->whereNumber('pago')
        ->middleware(RoleMiddleware::class.':tutor')
        ->name('tutor.pdf');

    Route::get('/calificaciones', [\App\Http\Controllers\CalificacionController::class, 'index'])
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('calificaciones');

    Route::post('/calificaciones', [\App\Http\Controllers\CalificacionController::class, 'store'])
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('calificaciones.store');

});

