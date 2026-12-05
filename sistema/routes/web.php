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

    Route::get('/docentes', [\App\Http\Controllers\CatalogoController::class, 'index'])->defaults('catalogo', 'docentes')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('docentes');

    Route::get('/grupos', [\App\Http\Controllers\CatalogoController::class, 'index'])->defaults('catalogo', 'grupos')
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('grupos');

    Route::get('/materias', [\App\Http\Controllers\CatalogoController::class, 'index'])->defaults('catalogo', 'materias')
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

    // Catalogos escolares: se conservan auth, usuario activo y 2FA.
    Route::get('/ciclos', [\App\Http\Controllers\CatalogoController::class, 'index'])
        ->defaults('catalogo', 'ciclos')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('ciclos');
    Route::post('/docentes', [\App\Http\Controllers\CatalogoController::class, 'store'])
        ->defaults('catalogo', 'docentes')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('docentes.store');

    Route::put('/docentes/{id}', [\App\Http\Controllers\CatalogoController::class, 'update'])
        ->defaults('catalogo', 'docentes')
        ->whereNumber('id')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('docentes.update');
    Route::post('/grupos', [\App\Http\Controllers\CatalogoController::class, 'store'])
        ->defaults('catalogo', 'grupos')
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('grupos.store');

    Route::put('/grupos/{id}', [\App\Http\Controllers\CatalogoController::class, 'update'])
        ->defaults('catalogo', 'grupos')
        ->whereNumber('id')
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('grupos.update');
    Route::post('/materias', [\App\Http\Controllers\CatalogoController::class, 'store'])
        ->defaults('catalogo', 'materias')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('materias.store');

    Route::put('/materias/{id}', [\App\Http\Controllers\CatalogoController::class, 'update'])
        ->defaults('catalogo', 'materias')
        ->whereNumber('id')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('materias.update');
    Route::post('/ciclos', [\App\Http\Controllers\CatalogoController::class, 'store'])
        ->defaults('catalogo', 'ciclos')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('ciclos.store');

    Route::put('/ciclos/{id}', [\App\Http\Controllers\CatalogoController::class, 'update'])
        ->defaults('catalogo', 'ciclos')
        ->whereNumber('id')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('ciclos.update');

});

