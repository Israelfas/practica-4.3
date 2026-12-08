<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
 * Comprobación de salud del backend.
 * - status: "ok" si el backend y la base de datos responden.
 * - base_datos: driver usado y si la conexión funcionó.
 * - cliente: IP que ve Laravel; detrás del proxy es la del nodo NGINX.
 */
Route::get('/health', function () {
    try {
        DB::select('select 1');
        $conectada = true;
    } catch (\Throwable $e) {
        $conectada = false;
    }

    return response()->json([
        'status' => $conectada ? 'ok' : 'degradado',
        'instancia' => config('app.instancia'),
        'host' => gethostname(),
        'base_datos' => [
            'driver' => DB::connection()->getDriverName(),
            'conectada' => $conectada,
        ],
        'cliente' => request()->ip(),
        'request_id' => request()->header('X-Request-ID'),
        'hora' => now()->toIso8601String(),
    ], $conectada ? 200 : 503);
});
