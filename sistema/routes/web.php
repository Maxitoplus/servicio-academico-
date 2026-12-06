<?php

use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PagoController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

// Recuperación de acceso mediante el broker de Laravel. El 2FA se conserva.
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [\App\Http\Controllers\RecuperacionController::class,'solicitud'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\RecuperacionController::class,'enviar'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\RecuperacionController::class,'formulario'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\RecuperacionController::class,'restablecer'])->middleware('throttle:5,1')->name('password.update');
});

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

    Route::get('/reportes', [\App\Http\Controllers\ReporteController::class, 'index'])
        ->middleware(RoleMiddleware::class.':administrador,direccion')->name('reportes.index');

    Route::get('/configuracion', [\App\Http\Controllers\AdministracionController::class,'configuracion'])->middleware(RoleMiddleware::class.':administrador')->name('admin.configuracion');
    Route::put('/configuracion', [\App\Http\Controllers\AdministracionController::class,'guardar'])->middleware(RoleMiddleware::class.':administrador')->name('admin.configuracion.guardar');
    Route::get('/bitacora', [\App\Http\Controllers\AdministracionController::class,'bitacora'])->middleware(RoleMiddleware::class.':administrador')->name('admin.bitacora');
    Route::get('/respaldos', [\App\Http\Controllers\AdministracionController::class,'respaldos'])->middleware(RoleMiddleware::class.':administrador')->name('admin.respaldos');

    Route::get('/informes', [\App\Http\Controllers\InformeIndividualController::class,'index'])->middleware(RoleMiddleware::class.':administrador,direccion,secretaria,cajero,tutor,alumno')->name('informes.index');
    Route::get('/informes/{id}/{tipo}', [\App\Http\Controllers\InformeIndividualController::class,'ver'])->whereNumber('id')->whereIn('tipo', ['academico','materias','cuenta'])->middleware(RoleMiddleware::class.':administrador,direccion,secretaria,cajero,tutor,alumno')->name('informes.ver');

    // Rutas CRUD Alumnos con subida de archivos (SCRUM-22)
    Route::get('/alumnos', [AlumnoController::class, 'index'])
        ->middleware(RoleMiddleware::class.':administrador,secretaria')
        ->name('alumnos');

    Route::get('/alumnos/nuevo', [AlumnoController::class, 'create'])->middleware(RoleMiddleware::class.':administrador,secretaria')->name('alumnos.create');
    Route::get('/alumnos/{alumno}/expediente', [AlumnoController::class, 'show'])->middleware(RoleMiddleware::class.':administrador,secretaria')->name('alumnos.show');
    Route::get('/alumnos/{alumno}/archivo/{tipo}', [AlumnoController::class,'archivo'])->whereIn('tipo', ['foto','documento'])->middleware(RoleMiddleware::class.':administrador,secretaria')->name('alumnos.archivo');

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
        ->middleware(RoleMiddleware::class.':administrador,rh')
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

    Route::get('/finanzas', [\App\Http\Controllers\FinanzasController::class,'index'])->middleware(RoleMiddleware::class.':administrador,cajero')->name('finanzas.index');
    Route::get('/finanzas/conceptos', [\App\Http\Controllers\FinanzasController::class,'conceptos'])->middleware(RoleMiddleware::class.':administrador')->name('finanzas.conceptos');
    Route::post('/finanzas/conceptos', [\App\Http\Controllers\FinanzasController::class,'crearConcepto'])->middleware(RoleMiddleware::class.':administrador')->name('finanzas.conceptos.store');
    Route::patch('/finanzas/conceptos/{id}', [\App\Http\Controllers\FinanzasController::class,'actualizarConcepto'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador')->name('finanzas.conceptos.update');
    Route::post('/finanzas/cargos', [\App\Http\Controllers\FinanzasController::class,'crearCargo'])->middleware(RoleMiddleware::class.':administrador,cajero')->name('finanzas.cargos.store');
    Route::get('/finanzas/cargos/{id}', [\App\Http\Controllers\FinanzasController::class,'verCargo'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador,cajero')->name('finanzas.cargos.ver');
    Route::get('/finanzas/cargos/{id}/pdf', [\App\Http\Controllers\FinanzasController::class,'fichaCargo'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador,cajero')->name('finanzas.cargos.ficha');
    Route::post('/finanzas/cargos/{id}/pagar', [\App\Http\Controllers\FinanzasController::class,'registrarPago'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador,cajero')->name('finanzas.pagos.store');
    Route::patch('/finanzas/pagos/{id}/cancelar', [\App\Http\Controllers\FinanzasController::class,'cancelarPago'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador')->name('finanzas.pagos.cancelar');
    Route::get('/finanzas/movimientos', [\App\Http\Controllers\FinanzasController::class,'movimientos'])->middleware(RoleMiddleware::class.':administrador,cajero')->name('finanzas.movimientos');
    Route::get('/finanzas/exportar', [\App\Http\Controllers\FinanzasController::class,'exportar'])->middleware(RoleMiddleware::class.':administrador,cajero')->name('finanzas.exportar');

    Route::get('/cuentas-escolares', [\App\Http\Controllers\SeguimientoController::class,'cuentas'])->middleware(RoleMiddleware::class.':administrador')->name('seguimiento.cuentas');
    Route::patch('/cuentas-escolares/{tipo}/{id}', [\App\Http\Controllers\SeguimientoController::class,'vincular'])->whereIn('tipo', ['docentes','alumnos'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador')->name('seguimiento.cuentas.vincular');
    Route::get('/horarios', [\App\Http\Controllers\SeguimientoController::class,'horarios'])->middleware(RoleMiddleware::class.':administrador')->name('seguimiento.horarios');
    Route::post('/horarios', [\App\Http\Controllers\SeguimientoController::class,'guardarHorario'])->middleware(RoleMiddleware::class.':administrador')->name('seguimiento.horarios.store');
    Route::delete('/horarios/{id}', [\App\Http\Controllers\SeguimientoController::class,'quitarHorario'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador')->name('seguimiento.horarios.destroy');
    Route::get('/mi-docencia', [\App\Http\Controllers\SeguimientoController::class,'docente'])->middleware(RoleMiddleware::class.':docente')->name('seguimiento.docente');
    Route::get('/mi-docencia/{id}', [\App\Http\Controllers\SeguimientoController::class,'grupoDocente'])->whereNumber('id')->middleware(RoleMiddleware::class.':docente')->name('seguimiento.docente.grupo');
    Route::post('/mi-docencia/{id}', [\App\Http\Controllers\SeguimientoController::class,'guardarNota'])->whereNumber('id')->middleware(RoleMiddleware::class.':docente')->name('seguimiento.docente.nota');
    Route::get('/mi-expediente', [\App\Http\Controllers\SeguimientoController::class,'familia'])->middleware(RoleMiddleware::class.':alumno')->name('seguimiento.alumno');
    Route::get('/mi-expediente/cargos/{id}/pdf', [\App\Http\Controllers\SeguimientoController::class,'ficha'])->whereNumber('id')->middleware(RoleMiddleware::class.':tutor,alumno')->name('seguimiento.ficha');
    Route::get('/mi-expediente/pagos/{id}/pdf', [\App\Http\Controllers\SeguimientoController::class,'recibo'])->whereNumber('id')->middleware(RoleMiddleware::class.':tutor,alumno')->name('seguimiento.recibo');

    Route::get('/tutor', [\App\Http\Controllers\SeguimientoController::class, 'familia'])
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
    Route::get('/calificaciones/{id}/editar', [\App\Http\Controllers\CalificacionController::class,'edit'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador')->name('calificaciones.edit');
    Route::put('/calificaciones/{id}', [\App\Http\Controllers\CalificacionController::class,'update'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador')->name('calificaciones.update');

    // Catalogos escolares: se conservan auth, usuario activo y 2FA.
    Route::get('/ciclos', [\App\Http\Controllers\CatalogoController::class, 'index'])
        ->defaults('catalogo', 'ciclos')
        ->middleware(RoleMiddleware::class.':administrador')
        ->name('ciclos');
    Route::get('/usuarios', [\App\Http\Controllers\ControlEscolarController::class, 'index'])
        ->defaults('modo', 'usuarios')->middleware(RoleMiddleware::class.':administrador')->name('escolar.usuarios');
    Route::post('/usuarios', [\App\Http\Controllers\ControlEscolarController::class, 'store'])
        ->defaults('modo', 'usuarios')->middleware(RoleMiddleware::class.':administrador')->name('escolar.usuarios.store');
    Route::get('/tutores', [\App\Http\Controllers\ControlEscolarController::class, 'index'])
        ->defaults('modo', 'tutores')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.tutores');
    Route::post('/tutores', [\App\Http\Controllers\ControlEscolarController::class, 'store'])
        ->defaults('modo', 'tutores')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.tutores.store');
    Route::get('/vinculos', [\App\Http\Controllers\ControlEscolarController::class, 'index'])
        ->defaults('modo', 'vinculos')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.vinculos');
    Route::post('/vinculos', [\App\Http\Controllers\ControlEscolarController::class, 'store'])
        ->defaults('modo', 'vinculos')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.vinculos.store');
    Route::get('/inscripciones', [\App\Http\Controllers\ControlEscolarController::class, 'index'])
        ->defaults('modo', 'inscripciones')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.inscripciones');
    Route::post('/inscripciones', [\App\Http\Controllers\ControlEscolarController::class, 'store'])
        ->defaults('modo', 'inscripciones')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.inscripciones.store');
    Route::get('/asignaciones-docentes', [\App\Http\Controllers\ControlEscolarController::class, 'index'])
        ->defaults('modo', 'asignaciones-docentes')->middleware(RoleMiddleware::class.':administrador')->name('escolar.asignaciones-docentes');
    Route::post('/asignaciones-docentes', [\App\Http\Controllers\ControlEscolarController::class, 'store'])
        ->defaults('modo', 'asignaciones-docentes')->middleware(RoleMiddleware::class.':administrador')->name('escolar.asignaciones-docentes.store');
    Route::get('/asignaciones-materias', [\App\Http\Controllers\ControlEscolarController::class, 'index'])
        ->defaults('modo', 'asignaciones-materias')->middleware(RoleMiddleware::class.':administrador')->name('escolar.asignaciones-materias');
    Route::post('/asignaciones-materias', [\App\Http\Controllers\ControlEscolarController::class, 'store'])
        ->defaults('modo', 'asignaciones-materias')->middleware(RoleMiddleware::class.':administrador')->name('escolar.asignaciones-materias.store');
    Route::get('/usuarios/{usuario}/editar', [\App\Http\Controllers\UsuarioController::class, 'edit'])->middleware([RoleMiddleware::class.':administrador','password.confirm'])->name('escolar.usuarios.edit');
    Route::put('/usuarios/{usuario}', [\App\Http\Controllers\UsuarioController::class, 'update'])->middleware([RoleMiddleware::class.':administrador','password.confirm'])->name('escolar.usuarios.update');

    Route::patch('/usuarios/{id}/estado', [\App\Http\Controllers\ControlEscolarController::class, 'estadoUsuario'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador')->name('escolar.usuarios.estado');
    Route::get('/tutores/{id}/editar', [\App\Http\Controllers\ControlEscolarController::class,'editarTutor'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.tutores.edit');
    Route::put('/tutores/{id}', [\App\Http\Controllers\ControlEscolarController::class,'actualizarTutor'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.tutores.update');
    Route::patch('/tutores/{id}/cuenta', [\App\Http\Controllers\ControlEscolarController::class, 'cuentaTutor'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.tutores.cuenta');
    Route::patch('/inscripciones/{id}/baja', [\App\Http\Controllers\ControlEscolarController::class, 'bajaInscripcion'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.inscripciones.baja');
    Route::delete('/vinculos/{id}', [\App\Http\Controllers\ControlEscolarController::class, 'desvincular'])->whereNumber('id')->middleware(RoleMiddleware::class.':administrador,secretaria')->name('escolar.vinculos.destroy');
    Route::post('/docentes', [\App\Http\Controllers\CatalogoController::class, 'store'])
        ->defaults('catalogo', 'docentes')
        ->middleware(RoleMiddleware::class.':administrador,rh')
        ->name('docentes.store');

    Route::put('/docentes/{id}', [\App\Http\Controllers\CatalogoController::class, 'update'])
        ->defaults('catalogo', 'docentes')
        ->whereNumber('id')
        ->middleware(RoleMiddleware::class.':administrador,rh')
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
