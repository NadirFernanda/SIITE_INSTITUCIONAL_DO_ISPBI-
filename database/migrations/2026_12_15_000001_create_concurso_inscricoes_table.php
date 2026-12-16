<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('concursos', function (Blueprint $table) {
            $table->boolean('aceita_inscricoes')->default(false);
            $table->date('inscricoes_ate')->nullable();
        });

        Schema::create('concurso_inscricoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('concurso_id')->constrained('concursos');
            $table->string('nome');
            $table->string('bi', 40);
            $table->string('email');
            $table->string('telefone', 40);
            $table->text('observacoes')->nullable();
            $table->string('documento_path');
            $table->string('documento_nome');
            $table->string('estado')->default('recebida');
            $table->timestamps();
            $table->unique(['concurso_id', 'bi']);
            $table->index(['concurso_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concurso_inscricoes');
        Schema::table('concursos', function (Blueprint $table) {
            $table->dropColumn(['aceita_inscricoes', 'inscricoes_ate']);
        });
    }
};
