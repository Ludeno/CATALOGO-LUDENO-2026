<?php

use App\Http\Controllers\CatalogoController as Catalogo;
use Illuminate\Support\Facades\Route;

Route::view('/', 'inicio')->name('inicio');
Route::get('/demo', [Catalogo::class, 'demo'])->name('demo');
Route::view('/ingresar', 'login')->name('login');
Route::post('/ingresar', [Catalogo::class, 'login'])->middleware('throttle:8,1');
Route::post('/salir', [Catalogo::class, 'logout'])->name('logout');
Route::get('/panel', [Catalogo::class, 'panel'])->name('panel');
Route::post('/panel', [Catalogo::class, 'crear'])->name('crear');
Route::get('/panel/{id}', [Catalogo::class, 'editar'])->name('editar');
Route::post('/panel/{id}/paginas', [Catalogo::class, 'agregar'])->name('agregar');
Route::post('/panel/{id}/publicar', [Catalogo::class, 'publicar'])->name('publicar');
Route::get('/catalogo/{id}', [Catalogo::class, 'ver'])->name('ver');
Route::get('/fotos/{id}/{campo}', [Catalogo::class, 'foto'])->whereIn('campo', ['actual','propuesta','alternativa'])->name('foto');

Route::get('/nuevo', fn() => session('catalogo_admin') ? view('nuevo') : to_route('login'))->name('nuevo');
Route::post('/panel/{id}/estilo', [Catalogo::class, 'estilo'])->name('estilo');
Route::post('/panel/{id}/retirar', [Catalogo::class, 'retirar'])->name('retirar');
Route::get('/archivo/{id}/{tipo}', [Catalogo::class, 'archivo'])->whereIn('tipo', ['pdf','portada','logo'])->name('archivo');

Route::post('/panel/{id}/papelera', [Catalogo::class, 'eliminar'])->name('eliminar');
Route::post('/panel/{id}/recuperar', [Catalogo::class, 'recuperar'])->name('recuperar');
Route::post('/panel/{id}/diseno', [Catalogo::class, 'diseno'])->name('diseno');
Route::post('/panel/{id}/hoja', [Catalogo::class, 'guardarHoja'])->name('guardarHoja');
Route::post('/panel/{id}/mueble/{pagina}', [Catalogo::class, 'agregar'])->whereNumber('pagina')->name('modificarMueble');
Route::get('/catalogo/{id}/imagen/{numero}', [Catalogo::class, 'imagenHoja'])->whereNumber('numero')->name('imagenHoja');

Route::post('/panel/{id}/precio-hoja', [Catalogo::class,'precioHoja'])->name('precioHoja');

Route::get('/marca/predeterminada', [Catalogo::class, 'logoPredeterminado'])->name('logoPredeterminado');
