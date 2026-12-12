<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('catalogos', function (Blueprint $t) {
            $t->softDeletes();
            $t->string('logo')->nullable();
            $t->string('plantilla', 20)->default('original');
        });
        Schema::create('marca_catalogos', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->string('logo');
        });
        Schema::create('ediciones_pdf', function (Blueprint $t) {
            $t->foreignUuid('catalogo_id')->constrained('catalogos')->cascadeOnDelete();
            $t->unsignedInteger('numero');
            $t->string('rotulo')->nullable();
            $t->decimal('precio',12,2)->nullable();
            $t->string('plantilla',20)->nullable();
            $t->string('imagen')->nullable();
            $t->primary(['catalogo_id','numero']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('ediciones_pdf');
        Schema::dropIfExists('marca_catalogos');
        Schema::table('catalogos', fn(Blueprint $t) => $t->dropColumn(['deleted_at','logo','plantilla']));
    }
};
