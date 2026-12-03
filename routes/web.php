<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeneralCargaController;
use App\Http\Controllers\RacCargaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\SesionesController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\PromesasController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\GestorAccesoController;
use App\Http\Controllers\Admin\ProcesosController;
use App\Http\Controllers\Admin\LogsController;


/*
| LOGIN
|--------------------------------------------------------------------------
*/

// Entrada principal del sistema
Route::get('/', function () {
    return auth()->check()
        ? redirect()->to(AuthController::inicio(auth()->user()))
        : redirect()->route('login');
});


// Mostrar login
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login')
    ->middleware('guest');

// Procesar login
Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process')
    ->middleware('guest');

// Cerrar sesión
Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');


/*
|--------------------------------------------------------------------------
| ADMINISTRADOR
|--------------------------------------------------------------------------
|
| Solo usuarios con role = admin
|
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', function () {
            return view('dashboard.admin');
        })->name('admin.dashboard');


        /*
        |--------------------------------------------------------------------------
        | Gestión de usuarios
        |--------------------------------------------------------------------------
        */

        // Lista de usuarios
        Route::get('/usuarios', [
            UserController::class,
            'index'
        ])->name('admin.usuarios.index');

        // Formulario crear usuario
        Route::get('/usuarios/crear', [
            UserController::class,
            'create'
        ])->name('admin.usuarios.create');

        // Guardar usuario
        Route::post('/usuarios', [
            UserController::class,
            'store'
        ])->name('admin.usuarios.store');

        // Formulario editar usuario
        Route::get('/usuarios/{user}/editar', [
            UserController::class,
            'edit'
        ])->name('admin.usuarios.edit');

        // Actualizar usuario
        Route::put('/usuarios/{user}', [
            UserController::class,
            'update'
        ])->name('admin.usuarios.update');

        // Activar / desactivar usuario
        Route::patch('/usuarios/{user}/estado', [
            UserController::class,
            'toggle'
        ])->name('admin.usuarios.toggle');

    });


/*
|--------------------------------------------------------------------------
| HERRAMIENTAS (Procesos / Logs)
|--------------------------------------------------------------------------
|
| admin y sistemas: sistemas es quien hace las cargas, así que también
| debe poder ver el estado de los procesos y el historial/logs.
|
*/

Route::middleware(['auth', 'role:admin,sistemas'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/procesos', [ProcesosController::class, 'index'])->name('admin.procesos.index');
        Route::post('/procesos/{uuid}/reintentar', [ProcesosController::class, 'reintentar'])->name('admin.procesos.reintentar');
        Route::post('/procesos/{uuid}/olvidar', [ProcesosController::class, 'olvidar'])->name('admin.procesos.olvidar');
        Route::post('/procesos/restaurar', [ProcesosController::class, 'restaurar'])->name('admin.procesos.restaurar');
        Route::post('/procesos/restaurar-rac', [ProcesosController::class, 'restaurarRac'])->name('admin.procesos.restaurar-rac');
        Route::post('/procesos/cancelar/{lote}', [ProcesosController::class, 'cancelar'])->name('admin.procesos.cancelar');
        Route::post('/procesos/sanitizar/{cartera}', [ProcesosController::class, 'sanitizar'])
            ->whereIn('cartera', ['general', 'rac', 'bbva'])
            ->name('admin.procesos.sanitizar');

        Route::get('/logs', [LogsController::class, 'index'])->name('admin.logs.index');
        Route::get('/sesiones', [SesionesController::class, 'index'])->name('admin.sesiones.index');

        // Reporte de asistencia (primera/última gestión por usuario y día)
        Route::get('/asistencia', [AsistenciaController::class, 'index'])->name('asistencia.index');
        Route::get('/asistencia/exportar', [AsistenciaController::class, 'exportar'])->name('asistencia.exportar');

        // Promesas de pago RAC (PP / CP)
        Route::get('/promesas', [PromesasController::class, 'index'])->name('promesas.index');
        Route::get('/promesas/exportar', [PromesasController::class, 'exportar'])->name('promesas.exportar');
    });


/*
|--------------------------------------------------------------------------
| SISTEMAS
|--------------------------------------------------------------------------
|
| Solo usuarios con role = sistemas
|
*/

Route::middleware(['auth', 'role:sistemas'])
    ->prefix('sistemas')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', function () {
            return view('dashboard.sistemas');
        })->name('sistemas.dashboard');


        /*
        |--------------------------------------------------------------------------
        | CARGA GENERAL
        |--------------------------------------------------------------------------
        */

        // Pantalla principal
        Route::get('/cargas/general', [
            GeneralCargaController::class,
            'index'
        ])->name('sistemas.general.index');

        // Preview del archivo
        Route::post('/cargas/general/preview', [
            GeneralCargaController::class,
            'preview'
        ])->name('sistemas.general.preview');

        // Confirmar carga
        Route::post('/cargas/general/confirmar', [
            GeneralCargaController::class,
            'confirmar'
        ])->name('sistemas.general.confirmar');

        // Consultar progreso
        Route::get('/cargas/general/estado/{id}', [
            GeneralCargaController::class,
            'estado'
        ])->name('sistemas.general.estado');


        /*
        |--------------------------------------------------------------------------
        | CARGA RAC
        |--------------------------------------------------------------------------
        */

        Route::get('/cargas/rac', [
            RacCargaController::class,
            'index'
        ])->name('sistemas.rac.index');

        Route::post('/cargas/rac/preview', [
            RacCargaController::class,
            'preview'
        ])->name('sistemas.rac.preview');

        Route::post('/cargas/rac/confirmar', [
            RacCargaController::class,
            'confirmar'
        ])->name('sistemas.rac.confirmar');

        Route::get('/cargas/rac/estado/{id}', [
            RacCargaController::class,
            'estado'
        ])->name('sistemas.rac.estado');

    });

// PRIMERO: crm/accesos (más específico) — esto ya lo tenías, no lo toques
Route::middleware(['auth', 'role:admin,sistemas'])->prefix('crm/accesos')->name('crm.accesos.')->group(function () {
    Route::get('/', [GestorAccesoController::class, 'index'])->name('index');
    Route::get('/{gestor}/{cartera}', [GestorAccesoController::class, 'edit'])->name('edit');
    Route::put('/{gestor}/{cartera}', [GestorAccesoController::class, 'update'])->name('update');
});

// DESPUÉS: crm/{cartera} (página única de búsqueda)
Route::middleware(['auth', 'role:admin,sistemas,gestor'])->prefix('crm')->name('crm.')->group(function () {
    Route::patch('/tema', [CrmController::class, 'guardarTema'])->name('tema');
    Route::get('/{cartera}', [CrmController::class, 'index'])->name('index');
    Route::get('/{cartera}/buscar', [CrmController::class, 'buscar'])->name('buscar');
    Route::get('/{cartera}/{id}/detalle', [CrmController::class, 'detalle'])->name('detalle');
    Route::post('/{cartera}/{id}/comentario', [CrmController::class, 'comentar'])->name('comentar');
});