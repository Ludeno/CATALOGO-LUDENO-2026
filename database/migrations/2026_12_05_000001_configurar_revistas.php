<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('catalogos', function (Blueprint $t) {
            $t->string('pdf')->nullable();
            $t->string('portada')->nullable();
            $t->string('fondo', 7)->default('#eeeae2');
        });
    }
    public function down(): void {
        Schema::table('catalogos', fn(Blueprint $t) => $t->dropColumn(['pdf','portada','fondo']));
    }
};
