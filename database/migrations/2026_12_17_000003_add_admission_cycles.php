<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedTinyInteger('active_key')->nullable()->unique();
            $table->timestamps();
        });

        // A edição dos dados anteriores não é dedutível com segurança do calendário.
        // O administrador deverá conferir e identificar esta edição antes de abrir a próxima.
        $legacyId = DB::table('admission_cycles')->insertGetId([
            'code' => 'LEGADO', 'active_key' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::table('candidaturas', function (Blueprint $table) {
            $table->foreignId('admission_cycle_id')->nullable()->constrained('admission_cycles');
        });
        Schema::table('curso_vagas', function (Blueprint $table) {
            $table->foreignId('admission_cycle_id')->nullable()->constrained('admission_cycles');
        });
        DB::table('candidaturas')->update(['admission_cycle_id' => $legacyId]);
        DB::table('curso_vagas')->update(['admission_cycle_id' => $legacyId]);

        Schema::table('candidaturas', function (Blueprint $table) {
            $table->foreignId('admission_cycle_id')->nullable(false)->change();
        });
        Schema::table('curso_vagas', function (Blueprint $table) {
            $table->foreignId('admission_cycle_id')->nullable(false)->change();
        });

        Schema::table('candidaturas', function (Blueprint $table) {
            $table->dropUnique('unique_candidatura_bi_periodo_curso');
            $table->unique(['admission_cycle_id', 'bi', 'periodo', 'curso'], 'unique_candidatura_cycle_bi_periodo_curso');
        });
        Schema::table('curso_vagas', function (Blueprint $table) {
            $table->dropUnique('curso_vagas_curso_periodo_unique');
            $table->unique(['admission_cycle_id', 'curso', 'periodo'], 'unique_curso_vagas_cycle_curso_periodo');
        });
    }

    public function down(): void
    {
        Schema::table('curso_vagas', function (Blueprint $table) {
            $table->dropUnique('unique_curso_vagas_cycle_curso_periodo');
            $table->dropConstrainedForeignId('admission_cycle_id');
            $table->unique(['curso', 'periodo']);
        });
        Schema::table('candidaturas', function (Blueprint $table) {
            $table->dropUnique('unique_candidatura_cycle_bi_periodo_curso');
            $table->dropConstrainedForeignId('admission_cycle_id');
            $table->unique(['bi', 'periodo', 'curso'], 'unique_candidatura_bi_periodo_curso');
        });
        Schema::dropIfExists('admission_cycles');
    }
};
