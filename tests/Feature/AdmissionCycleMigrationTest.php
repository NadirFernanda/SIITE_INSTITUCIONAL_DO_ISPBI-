<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class AdmissionCycleMigrationTest extends TestCase
{
    public function test_migration_preserves_old_records_and_allows_same_bi_in_a_new_cycle(): void
    {
        if (config('app.env') !== 'testing'
            || config('database.default') !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Testes recusados: a base de dados não é SQLite em memória.');
        }

        Schema::create('candidaturas', function (Blueprint $table) {
            $table->id();
            $table->string('bi');
            $table->string('curso');
            $table->string('periodo');
            $table->unique(['bi', 'periodo', 'curso'], 'unique_candidatura_bi_periodo_curso');
        });
        Schema::create('curso_vagas', function (Blueprint $table) {
            $table->id();
            $table->string('curso');
            $table->string('periodo');
            $table->unsignedInteger('vagas');
            $table->unique(['curso', 'periodo']);
        });
        DB::table('candidaturas')->insert([
            'id' => 1, 'bi' => '024187059BA057', 'curso' => 'Enfermagem', 'periodo' => 'regular',
        ]);
        DB::table('curso_vagas')->insert([
            'id' => 1, 'curso' => 'Enfermagem', 'periodo' => 'regular', 'vagas' => 20,
        ]);

        $migration = require base_path('database/migrations/2026_12_17_000003_add_admission_cycles.php');
        $migration->up();

        $this->assertDatabaseHas('candidaturas', ['id' => 1, 'admission_cycle_id' => 1]);
        $this->assertDatabaseHas('curso_vagas', ['id' => 1, 'admission_cycle_id' => 1, 'vagas' => 20]);
        $this->assertDatabaseHas('admission_cycles', ['id' => 1, 'code' => 'LEGADO', 'active_key' => 1]);
        $this->assertSame(1, DB::selectOne("SELECT [notnull] AS required FROM pragma_table_info('candidaturas') WHERE name = 'admission_cycle_id'")->required);

        DB::table('admission_cycles')->insert(['id' => 2, 'code' => '2027/2028']);
        DB::table('candidaturas')->insert([
            'id' => 2, 'admission_cycle_id' => 2,
            'bi' => '024187059BA057', 'curso' => 'Enfermagem', 'periodo' => 'regular',
        ]);
        DB::table('curso_vagas')->insert([
            'id' => 2, 'admission_cycle_id' => 2,
            'curso' => 'Enfermagem', 'periodo' => 'regular', 'vagas' => 30,
        ]);
        $this->assertDatabaseCount('candidaturas', 2);
        $this->assertDatabaseCount('curso_vagas', 2);
    }
}
