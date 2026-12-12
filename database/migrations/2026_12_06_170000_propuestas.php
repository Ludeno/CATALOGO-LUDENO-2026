<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['catalogos', 'ediciones_pdf', 'paginas'] as $tabla) {
            if (!Schema::hasColumn($tabla, 'motivo')) {
                Schema::table($tabla, fn (Blueprint $t) => $t->string('motivo', 16)->nullable());
            }
            if ($tabla !== 'catalogos') {
                foreach (['precio_1', 'precio_2'] as $campo) {
                    if (!Schema::hasColumn($tabla, $campo)) {
                        Schema::table($tabla, fn (Blueprint $t) => $t->decimal($campo, 12, 2)->nullable());
                    }
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['ediciones_pdf', 'paginas'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->dropColumn(['motivo', 'precio_1', 'precio_2']));
        }
        Schema::table('catalogos', fn (Blueprint $t) => $t->dropColumn('motivo'));
    }
};
