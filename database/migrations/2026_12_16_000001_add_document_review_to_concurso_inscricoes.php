<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('concurso_inscricoes', function (Blueprint $table) {
            $table->json('documentos_em_revisao')->nullable();
            $table->json('documentos_para_substituir')->nullable();
            $table->string('substituicao_token_hash', 64)->nullable();
            $table->timestamp('substituicao_expira_em')->nullable();
            $table->text('substituicao_motivo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('concurso_inscricoes', function (Blueprint $table) {
            $table->dropColumn([
                'documentos_em_revisao', 'documentos_para_substituir', 'substituicao_token_hash',
                'substituicao_expira_em', 'substituicao_motivo',
            ]);
        });
    }
};
