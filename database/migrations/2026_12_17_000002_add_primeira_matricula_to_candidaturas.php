<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidaturas', function (Blueprint $table) {
            $table->timestamp('matricula_pagamento_confirmado_em')->nullable();
            $table->foreignId('matricula_pagamento_confirmado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('matricula_aprovada_em')->nullable();
            $table->string('matricula_ano_lectivo', 9)->nullable();
            $table->foreignId('matricula_aprovada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('matricula_rejeitada_em')->nullable();
            $table->foreignId('matricula_rejeitada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('matricula_motivo_rejeicao')->nullable();
            $table->string('matricula_assinatura_codigo', 32)->nullable();
            $table->string('matricula_multiplo_estado', 32)->nullable();
            $table->string('matricula_multiplo_referencia')->nullable();
            $table->timestamp('matricula_multiplo_sincronizado_em')->nullable();
            $table->text('matricula_multiplo_erro')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('candidaturas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('matricula_pagamento_confirmado_por');
            $table->dropConstrainedForeignId('matricula_aprovada_por');
            $table->dropConstrainedForeignId('matricula_rejeitada_por');
            $table->dropColumn([
                'matricula_pagamento_confirmado_em', 'matricula_aprovada_em',
                'matricula_rejeitada_em', 'matricula_ano_lectivo', 'matricula_motivo_rejeicao',
                'matricula_assinatura_codigo', 'matricula_multiplo_estado',
                'matricula_multiplo_referencia', 'matricula_multiplo_sincronizado_em',
                'matricula_multiplo_erro',
            ]);
        });
    }
};
