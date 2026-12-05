<?php

use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GrupoController;
use App\Http\Controllers\HorarioController;
use App\Http\Controllers\DocenteController;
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

    // ---------- Alumnos (administrador, secretaria) ----------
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

    // ---------- Docentes y materias (solo administrador) ----------
    Route::get('/docentes', [DocenteController::class, 'index'])
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('docentes');

    Route::view('/materias', 'materias')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('materias');
    // ---------- Grupos, asignaciones y horarios (administrador, secretaria) ----------
    Route::middleware(RoleMiddleware::class.':administrador,secretaria')->group(function () {

        Route::get('/grupos', [GrupoController::class, 'index'])->name('grupos');
        Route::get('/grupos/{grupo}', [GrupoController::class, 'show'])->name('grupos.show');

        Route::post('/grupos/{grupo}/docentes', [GrupoController::class, 'asignarDocente'])
            ->name('grupos.docentes.store');
        Route::delete('/grupos/{grupo}/docentes/{docente}', [GrupoController::class, 'quitarDocente'])
            ->name('grupos.docentes.destroy');
        Route::post('/grupos/{grupo}/materias', [GrupoController::class, 'asignarMateria'])
            ->name('grupos.materias.store');

        Route::post('/grupos/{grupo}/horarios', [HorarioController::class, 'store'])
            ->name('horarios.store');
        Route::delete('/horarios/{horario}', [HorarioController::class, 'destroy'])
            ->name('horarios.destroy');
        Route::get('/docentes/{docente}/horario', [HorarioController::class, 'docente'])
            ->name('docentes.horario');
    });

    // ---------- Cobro (administrador, cajero) ----------
    Route::middleware(RoleMiddleware::class.':administrador,cajero')->group(function () {

        Route::get('/pagos', [CobroController::class, 'index'])->name('pagos');
        Route::get('/pagos/alumno/{alumno}', [CobroController::class, 'show'])->name('pagos.alumno');
        Route::post('/pagos/alumno/{alumno}', [CobroController::class, 'store'])->name('pagos.store');
        Route::get('/pagos/{pago}/ficha', [CobroController::class, 'ficha'])->name('pagos.ficha');
    });

    // ---------- Cancelar pagos (solo administrador) ----------
    Route::patch('/pagos/{pago}/cancelar', [CobroController::class, 'cancelar'])
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('pagos.cancelar');

});