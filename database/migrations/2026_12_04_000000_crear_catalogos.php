<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('catalogos', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('titulo');
            $t->boolean('publicado')->default(false);
            $t->timestamps();
        });
        Schema::create('paginas', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('catalogo_id')->constrained('catalogos')->cascadeOnDelete();
            $t->string('nombre');
            $t->decimal('precio', 12, 2);
            $t->string('actual');
            $t->string('propuesta');
            $t->string('alternativa')->nullable();
        });
    }
    public function down(): void {
        Schema::dropIfExists('paginas');
        Schema::dropIfExists('catalogos');
    }
};
