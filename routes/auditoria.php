<?php

use App\Http\Controllers\AuditoriaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'sesion.activa', 'role:auditoria'])
    ->prefix('auditoria')->name('auditoria.')->controller(AuditoriaController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/resumen', 'resumen')->name('resumen');
        Route::get('/seguridad', 'seguridad')->name('seguridad');
        Route::get('/historial', 'historial')->name('historial');
        Route::get('/exportar/{seccion}/{formato}', 'exportar')
            ->whereIn('seccion', ['bitacora', 'seguridad', 'historial'])
            ->whereIn('formato', ['excel', 'pdf'])->name('exportar');
        Route::get('/{id}/recurso', 'recurso')->whereNumber('id')->name('recurso');
        Route::get('/{id}/recurso/exportar/{formato}', 'exportarRecurso')
            ->whereNumber('id')->whereIn('formato', ['excel', 'pdf'])->name('recurso.exportar');
        Route::get('/{id}/detalle', 'detalle')->whereNumber('id')->name('detalle');
    });
