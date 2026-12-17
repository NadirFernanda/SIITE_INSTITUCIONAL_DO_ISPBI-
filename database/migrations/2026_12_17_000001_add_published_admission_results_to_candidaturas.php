<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidaturas', function (Blueprint $table) {
            $table->string('resultado_final')->nullable()->index();
            $table->decimal('nota_final', 5, 2)->nullable();
            $table->timestamp('resultado_publicado_em')->nullable();
            $table->foreignId('resultado_publicado_por')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('candidaturas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resultado_publicado_por');
            $table->dropColumn(['resultado_final', 'nota_final', 'resultado_publicado_em']);
        });
    }
};
