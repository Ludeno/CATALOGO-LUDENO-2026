<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

Artisan::command('catalogo:clave', function () {
    $clave = $this->secret('Elige una clave de administrador (mínimo 10 caracteres)');
    if (strlen((string) $clave) < 10 || $clave !== $this->secret('Repite la clave')) {
        $this->error('Clave corta o confirmación diferente.');
        return 1;
    }
    Storage::disk('local')->put('clave-admin', Hash::make($clave));
    $this->info('Clave guardada.');
})->purpose('Establecer la clave del panel');
