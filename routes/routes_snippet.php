<?php
// Agregar estas rutas en routes/web.php (protegidas con tu middleware de auth habitual)

use App\Http\Controllers\GeneralCargaController;

Route::prefix('general/carga')->name('general.carga.')->middleware(['auth'])->group(function () {
    // Pantalla principal (3 etapas en una sola vista)
    Route::get('/', [GeneralCargaController::class, 'index'])->name('index');

    // Etapa 1 -> 2: sube el archivo y devuelve preview (conteo por subcartera) SIN tocar la BD
    Route::post('/preview', [GeneralCargaController::class, 'preview'])->name('preview');

    // Etapa 2 -> 3: confirma y dispara el job en background (aquí sí se hace TRUNCATE + carga)
    Route::post('/confirmar', [GeneralCargaController::class, 'confirmar'])->name('confirmar');

    // Polling de progreso durante la etapa 3
    Route::get('/estado/{id}', [GeneralCargaController::class, 'estado'])->name('estado');
});
