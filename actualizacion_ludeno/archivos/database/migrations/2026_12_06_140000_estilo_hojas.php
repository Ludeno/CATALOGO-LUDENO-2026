<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        foreach (['ediciones_pdf', 'paginas'] as $tabla) {
            if (!Schema::hasColumn($tabla, 'estilo')) {
                Schema::table($tabla, fn (Blueprint $t) => $t->json('estilo')->nullable());
            }
        }
    }
    public function down(): void {
        foreach (['ediciones_pdf', 'paginas'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->dropColumn('estilo'));
        }
    }
};
