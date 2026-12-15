<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('concursos', function (Blueprint $table) {
            $table->string('perfil_documental', 20)->default('geral');
            $table->json('documentos_exigidos')->nullable();
        });

        Schema::table('concurso_inscricoes', function (Blueprint $table) {
            $table->json('documentos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('concurso_inscricoes', fn (Blueprint $table) => $table->dropColumn('documentos'));
        Schema::table('concursos', fn (Blueprint $table) => $table->dropColumn(['perfil_documental', 'documentos_exigidos']));
    }
};
