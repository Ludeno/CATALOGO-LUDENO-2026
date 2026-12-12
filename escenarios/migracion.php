<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('catalogos','escenario')) Schema::table('catalogos', fn(Blueprint $t)=>$t->string('escenario',16)->nullable());
    }
    public function down(): void { Schema::table('catalogos', fn(Blueprint $t)=>$t->dropColumn('escenario')); }
};
