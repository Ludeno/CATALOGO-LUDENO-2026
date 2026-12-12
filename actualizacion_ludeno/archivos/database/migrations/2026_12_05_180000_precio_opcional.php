<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('paginas', fn(Blueprint $t) => $t->decimal('precio',12,2)->nullable()->change());
    }
    public function down(): void {
        if (\Illuminate\Support\Facades\DB::table('paginas')->whereNull('precio')->exists()) {
            throw new RuntimeException('Existen muebles sin precio. Asigna sus importes antes de revertir.');
        }
        Schema::table('paginas', fn(Blueprint $t) => $t->decimal('precio',12,2)->nullable(false)->change());
    }
};
