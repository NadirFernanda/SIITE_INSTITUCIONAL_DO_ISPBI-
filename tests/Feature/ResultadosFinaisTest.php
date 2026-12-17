<?php

namespace Tests\Feature;

use App\Models\Candidatura;
use App\Models\User;
use App\Services\PublicacaoResultadosService;
use App\Services\AdmissaoService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ResultadosFinaisTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if ($this->app->configurationIsCached()
            || config('app.env') !== 'testing'
            || config('database.default') !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Testes recusados: a base de dados não é SQLite em memória.');
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('role');
            $table->timestamps();
        });
        Schema::create('admission_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedTinyInteger('active_key')->nullable()->unique();
            $table->timestamps();
        });
        DB::table('admission_cycles')->insert([
            'id' => 1, 'code' => '2026/2027', 'active_key' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Schema::create('candidaturas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admission_cycle_id');
            $table->string('nome');
            $table->string('email')->nullable();
            $table->string('telefone');
            $table->string('bi');
            $table->string('curso');
            $table->string('periodo');
            $table->string('necessidade_especial')->nullable();
            $table->string('status')->default('pendente');
            $table->boolean('pagamento_confirmado')->default(false);
            $table->decimal('nota_exame', 5, 2)->nullable();
            $table->timestamp('assinado_em')->nullable();
            $table->timestamp('nota_lancada_em')->nullable();
            $table->string('resultado_admissao')->nullable();
            $table->timestamp('resultado_calculado_em')->nullable();
            $table->unsignedBigInteger('resultado_calculado_por')->nullable();
            $table->string('resultado_final')->nullable();
            $table->decimal('nota_final', 5, 2)->nullable();
            $table->timestamp('resultado_publicado_em')->nullable();
            $table->unsignedBigInteger('resultado_publicado_por')->nullable();
            $table->timestamp('matricula_pagamento_confirmado_em')->nullable();
            $table->unsignedBigInteger('matricula_pagamento_confirmado_por')->nullable();
            $table->timestamp('matricula_aprovada_em')->nullable();
            $table->string('matricula_ano_lectivo')->nullable();
            $table->unsignedBigInteger('matricula_aprovada_por')->nullable();
            $table->timestamp('matricula_rejeitada_em')->nullable();
            $table->unsignedBigInteger('matricula_rejeitada_por')->nullable();
            $table->text('matricula_motivo_rejeicao')->nullable();
            $table->string('matricula_assinatura_codigo')->nullable();
            $table->string('matricula_multiplo_estado')->nullable();
            $table->string('matricula_multiplo_referencia')->nullable();
            $table->timestamp('matricula_multiplo_sincronizado_em')->nullable();
            $table->text('matricula_multiplo_erro')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('curso_vagas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admission_cycle_id');
            $table->string('curso');
            $table->string('periodo');
            $table->unsignedInteger('vagas')->default(0);
            $table->timestamps();
        });

        $this->withHeader('User-Agent', 'ResultadosFinaisTestBot');
    }

    public function test_publication_is_guarded_and_admitted_candidate_appears_in_secretariat(): void
    {
        $this->actingAs($this->user('admin'));
        $admitido = $this->candidato('Ana Admitida', '024187059BA057', 'admitido', 14.5);
        $this->candidato('Bento Não Admitido', '024187059BA058', 'nao_admitido', 8.0);
        $this->get(route('secretaria.admitidos.index'))->assertOk()->assertDontSee('Ana Admitida');

        $this->actingAs($this->user('tecnico'));
        $this->get(route('secretaria.admitidos.index'))->assertRedirect(route('login'));
        $this->post(route('resultados.consultar'), ['ficha' => $admitido->id, 'bi' => $admitido->bi])
            ->assertOk()->assertDontSee('Ana Admitida');

        $this->actingAs($this->user('admin'));

        $this->post(route('admin.resultados.publicar'), [
            'curso' => 'Engenharia Informática', 'periodo' => 'regular', 'cycle_id' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('candidaturas', ['id' => $admitido->id, 'resultado_final' => 'admitido']);
        $this->post(route('resultados.consultar'), ['ficha' => $admitido->id, 'bi' => $admitido->bi])
            ->assertOk()->assertSee('Ana Admitida')->assertSee('Admitido');
        $this->post(route('resultados.consultar'), ['ficha' => $admitido->id, 'bi' => '000000000AA000'])
            ->assertOk()->assertDontSee('Ana Admitida');
        $this->actingAs($this->user('secretaria'));
        $this->get(route('secretaria.admitidos.index'))->assertOk()
            ->assertSee('Ana Admitida')->assertDontSee('Bento Não Admitido');
    }

    public function test_pending_result_cannot_be_published(): void
    {
        $this->actingAs($this->user('admin'));
        $this->candidato('Sem nota', '024187059BA059', null, null);

        $this->expectException(ValidationException::class);
        app(PublicacaoResultadosService::class)->publicar('Engenharia Informática', 'regular', 1);
    }

    public function test_admin_can_create_and_activate_a_new_admission_cycle(): void
    {
        $this->actingAs($this->user('admin'));
        $this->post(route('admin.resultados.edicoes.store'), ['code' => '2027/2029'])
            ->assertSessionHasErrors('code');
        $this->post(route('admin.resultados.edicoes.store'), ['code' => '2027/2028'])
            ->assertRedirect();
        $newCycleId = DB::table('admission_cycles')->where('code', '2027/2028')->value('id');
        $this->assertNotNull($newCycleId);

        $this->post(route('admin.resultados.edicoes.activate', $newCycleId))->assertRedirect();
        $this->assertDatabaseHas('admission_cycles', ['id' => 1, 'active_key' => null]);
        $this->assertDatabaseHas('admission_cycles', ['id' => $newCycleId, 'active_key' => 1]);
    }

    public function test_results_and_vacancies_are_isolated_by_admission_cycle(): void
    {
        $this->actingAs($this->user('admin'));
        DB::table('admission_cycles')->insert([
            'id' => 2, 'code' => '2027/2028', 'active_key' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $old = $this->candidato('Ana Edição Antiga', '024187059BA057', 'admitido', 14.5);
        $new = $this->candidato('Bento Edição Nova', '024187059BA058', 'admitido', 15.0, 2);

        $this->post(route('admin.resultados.publicar'), [
            'cycle_id' => 1, 'curso' => 'Engenharia Informática', 'periodo' => 'regular',
        ])->assertRedirect();
        $this->assertNotNull($old->fresh()->resultado_publicado_em);
        $this->assertNull($new->fresh()->resultado_publicado_em);

        $this->post(route('admin.resultados.vagas'), [
            'cycle_id' => 1, 'vagas' => ['Engenharia Informática|regular' => 20],
        ])->assertRedirect();
        $this->assertDatabaseHas('curso_vagas', [
            'admission_cycle_id' => 1, 'curso' => 'Engenharia Informática', 'vagas' => 20,
        ]);
        $this->assertDatabaseMissing('curso_vagas', ['admission_cycle_id' => 2]);

        $this->get(route('admin.resultados.index', ['cycle' => 1]))
            ->assertOk()->assertSee('2026/2027');

        $this->get(route('admin.resultados.show', [
            'cycle' => 1, 'curso' => 'Engenharia Informática', 'periodo' => 'regular',
        ]))->assertOk()->assertSee('Ana Edição Antiga')->assertDontSee('Bento Edição Nova');
        $this->post(route('admin.resultados.publicar'), [
            'cycle_id' => 2, 'curso' => 'Engenharia Informática', 'periodo' => 'regular',
        ])->assertSessionHasErrors('cycle_id');

        $this->actingAs($this->user('presidencia'));
        $this->get(route('presidencia.resultados.index', ['cycle' => 2]))
            ->assertOk()->assertSee('2027/2028');
        $this->get(route('presidencia.resultados.show', [
            'cycle' => 2, 'curso' => 'Engenharia Informática', 'periodo' => 'regular',
        ]))->assertOk()->assertSee('Bento Edição Nova')->assertDontSee('Ana Edição Antiga');
    }

    public function test_passing_the_exam_does_not_imply_admission_below_the_cutoff(): void
    {
        $this->actingAs($this->user('admin'));
        DB::table('curso_vagas')->insert([
            'admission_cycle_id' => 1, 'curso' => 'Engenharia Informática',
            'periodo' => 'regular', 'vagas' => 1,
        ]);
        $admitido = $this->candidato('Nota dezasseis', '024187059BA061', null, 16.0);
        $aprovadoSemVaga = $this->candidato('Nota doze', '024187059BA062', null, 12.0);
        $reprovado = $this->candidato('Nota nove', '024187059BA063', null, 9.0);

        $resumo = app(AdmissaoService::class)->calcular('Engenharia Informática', 'regular', 1);
        $this->assertSame(16.0, $resumo['geral']['nota_corte']);
        $this->assertSame('admitido', $admitido->fresh()->resultado_admissao);
        $this->assertSame('nao_admitido', $aprovadoSemVaga->fresh()->resultado_admissao);
        $this->assertSame('nao_admitido', $reprovado->fresh()->resultado_admissao);

        app(PublicacaoResultadosService::class)->publicar('Engenharia Informática', 'regular', 1);
        $this->post(route('resultados.consultar'), [
            'ficha' => $aprovadoSemVaga->id, 'bi' => $aprovadoSemVaga->bi,
        ])->assertOk()->assertSee('Aprovado')->assertSee('Não admitido')->assertSee('não obteve vaga');
        $this->post(route('resultados.consultar'), [
            'ficha' => $reprovado->id, 'bi' => $reprovado->bi,
        ])->assertOk()->assertSee('Reprovado')->assertSee('Não admitido');
    }

    public function test_reserved_places_are_subtracted_from_general_places(): void
    {
        $this->actingAs($this->user('admin'));
        DB::table('curso_vagas')->insert([
            'admission_cycle_id' => 1, 'curso' => 'Engenharia Informática',
            'periodo' => 'regular', 'vagas' => 34,
        ]);
        for ($i = 0; $i < 34; $i++) {
            $this->candidato('Geral '.($i + 1), 'BI'.str_pad((string) $i, 12, '0', STR_PAD_LEFT), null, 20.0 - $i * 0.1);
        }
        $especial = $this->candidato('Reserva especial', 'BI999999999999', null, 12.0);
        $especial->update(['necessidade_especial' => 'Filhos de antigos combatentes']);

        $resumo = app(AdmissaoService::class)->calcular('Engenharia Informática', 'regular', 1);

        $this->assertSame(33, $resumo['geral']['vagas']);
        $this->assertSame(33, $resumo['geral']['admitidos']);
        $this->assertSame('admitido', $especial->fresh()->resultado_admissao);
        $this->assertSame(34, DB::table('candidaturas')->where('resultado_admissao', 'admitido')->count());
    }

    public function test_one_hundred_places_are_split_into_ninety_one_general_and_nine_reserved(): void
    {
        $this->actingAs($this->user('admin'));
        DB::table('curso_vagas')->insert([
            'admission_cycle_id' => 1, 'curso' => 'Engenharia Informática',
            'periodo' => 'regular', 'vagas' => 100,
        ]);

        for ($i = 0; $i < 100; $i++) {
            $this->candidato('Geral '.($i + 1), 'G'.str_pad((string) $i, 13, '0', STR_PAD_LEFT), null, round(20 - $i * 0.1, 1));
        }
        foreach (Candidatura::categoriasEspeciaisPermitidas('Engenharia Informática') as $categoryIndex => $category) {
            for ($i = 0; $i < 3; $i++) {
                $candidate = $this->candidato(
                    'Reservada '.$categoryIndex.'-'.$i,
                    'R'.$categoryIndex.str_pad((string) $i, 12, '0', STR_PAD_LEFT),
                    null,
                    12.0 - $i * 0.1
                );
                $candidate->update(['necessidade_especial' => $category]);
            }
        }

        $summary = app(AdmissaoService::class)->calcular('Engenharia Informática', 'regular', 1);

        $this->assertSame(91, $summary['geral']['vagas']);
        $this->assertSame(91, $summary['geral']['admitidos']);
        $this->assertSame(100, DB::table('candidaturas')->where('resultado_admissao', 'admitido')->count());
        foreach ($summary['categorias'] as $category) {
            $this->assertSame(3, $category['quota']);
            $this->assertSame(3, $category['admitidos']);
        }
    }

    public function test_published_result_cannot_be_published_again(): void
    {
        $this->actingAs($this->user('admin'));
        $this->candidato('Ana Admitida', '024187059BA057', 'admitido', 14.5);
        $publicacao = app(PublicacaoResultadosService::class);
        $publicacao->publicar('Engenharia Informática', 'regular', 1);

        $this->expectException(ValidationException::class);
        $publicacao->publicar('Engenharia Informática', 'regular', 1);
    }

    public function test_first_enrolment_flows_from_secretariat_to_daac_and_multiplo(): void
    {
        $this->actingAs($this->user('admin'));
        $admitido = $this->candidato('Ana Admitida', '024187059BA057', 'admitido', 14.5);
        app(PublicacaoResultadosService::class)->publicar('Engenharia Informática', 'regular', 1);

        $this->actingAs($this->user('daac'));
        $this->get(route('daac.matriculas-iniciais.index'))->assertOk()->assertDontSee('Ana Admitida');
        $this->post(route('daac.matriculas-iniciais.aprovar', $admitido), ['confirmar' => '1', 'ano_lectivo' => '2026/2027'])
            ->assertStatus(409);

        $this->actingAs($this->user('secretaria'));
        $this->get(route('secretaria.admitidos.show', $admitido))->assertOk()->assertSee('Ana Admitida');
        $this->post(route('secretaria.admitidos.confirmar-pagamento', $admitido))->assertRedirect();
        $this->assertNotNull($admitido->fresh()->matricula_pagamento_confirmado_em);

        config()->set('services.multiplo.matricula_url', 'https://multiplo.example.test/matriculas');
        config()->set('services.multiplo.token', 'test-token');
        Http::fake(['multiplo.example.test/*' => Http::response(['student_id' => 'ST-42'], 201)]);

        $this->actingAs($this->user('daac'));
        $this->get(route('daac.matriculas-iniciais.index'))->assertOk()->assertSee('Ana Admitida');
        $this->post(route('daac.matriculas-iniciais.aprovar', $admitido), ['confirmar' => '1', 'ano_lectivo' => '2026/2027'])
            ->assertRedirect();
        $this->assertDatabaseHas('candidaturas', [
            'id' => $admitido->id,
            'matricula_multiplo_estado' => 'sincronizada',
            'matricula_multiplo_referencia' => 'ST-42',
        ]);
        Http::assertSentCount(1);
    }

    public function test_daac_cannot_sign_unpaid_or_rejected_application(): void
    {
        $this->actingAs($this->user('daac'));
        $unpaid = Candidatura::create([
            'admission_cycle_id' => 1, 'nome' => 'Sem pagamento',
            'bi' => '024187059BA071', 'telefone' => '923000000',
            'curso' => 'Engenharia Informática', 'periodo' => 'regular',
            'pagamento_confirmado' => false,
        ]);
        $rejected = Candidatura::create([
            'admission_cycle_id' => 1, 'nome' => 'Rejeitada',
            'bi' => '024187059BA072', 'telefone' => '923000001',
            'curso' => 'Engenharia Informática', 'periodo' => 'regular',
            'pagamento_confirmado' => true, 'status' => 'rejeitada',
        ]);

        $this->post(route('daac.candidaturas.assinar', $unpaid), ['confirmar' => '1'])
            ->assertSessionHas('error');
        $this->post(route('daac.candidaturas.assinar', $rejected), ['confirmar' => '1'])
            ->assertSessionHas('error');
        $this->assertNull($unpaid->fresh()->assinado_em);
        $this->assertNull($rejected->fresh()->assinado_em);
    }

    public function test_first_enrolment_waits_for_multiplo_configuration_without_losing_daac_approval(): void
    {
        $this->actingAs($this->user('admin'));
        $admitido = $this->candidato('Ana Admitida', '024187059BA057', 'admitido', 14.5);
        app(PublicacaoResultadosService::class)->publicar('Engenharia Informática', 'regular', 1);

        $this->actingAs($this->user('secretaria'));
        $this->post(route('secretaria.admitidos.confirmar-pagamento', $admitido))->assertRedirect();

        config()->set('services.multiplo.matricula_url', null);
        config()->set('services.multiplo.token', null);
        Http::fake();

        $this->actingAs($this->user('daac'));
        $this->post(route('daac.matriculas-iniciais.aprovar', $admitido), [
            'confirmar' => '1', 'ano_lectivo' => '2026/2027',
        ])->assertRedirect();

        $this->assertDatabaseHas('candidaturas', [
            'id' => $admitido->id,
            'matricula_ano_lectivo' => '2026/2027',
            'matricula_multiplo_estado' => 'aguarda_configuracao',
        ]);
        Http::assertNothingSent();
    }

    public function test_rejection_does_not_send_first_enrolment_to_multiplo(): void
    {
        $this->actingAs($this->user('admin'));
        $admitido = $this->candidato('Ana Admitida', '024187059BA057', 'admitido', 14.5);
        app(PublicacaoResultadosService::class)->publicar('Engenharia Informática', 'regular', 1);

        $this->actingAs($this->user('secretaria'));
        $this->post(route('secretaria.admitidos.confirmar-pagamento', $admitido))->assertRedirect();

        Http::fake();
        $this->actingAs($this->user('daac'));
        $this->post(route('daac.matriculas-iniciais.rejeitar', $admitido), [
            'motivo' => 'Documento por corrigir',
        ])->assertRedirect();

        $this->assertDatabaseHas('candidaturas', [
            'id' => $admitido->id,
            'matricula_motivo_rejeicao' => 'Documento por corrigir',
            'matricula_multiplo_estado' => null,
        ]);
        Http::assertNothingSent();

        $this->post(route('daac.matriculas-iniciais.reabrir', $admitido))->assertRedirect();
        $this->assertNull($admitido->fresh()->matricula_rejeitada_em);
    }

    private function candidato(string $nome, string $bi, ?string $resultado, ?float $nota, int $cycleId = 1): Candidatura
    {
        return Candidatura::create([
            'admission_cycle_id' => $cycleId,
            'nome' => $nome,
            'bi' => $bi,
            'telefone' => '923000000',
            'curso' => 'Engenharia Informática',
            'periodo' => 'regular',
            'pagamento_confirmado' => true,
            'nota_exame' => $nota,
            'assinado_em' => now()->subMinutes(2),
            'nota_lancada_em' => $nota !== null ? now()->subMinute() : null,
            'resultado_admissao' => $resultado,
            'resultado_calculado_em' => $resultado !== null ? now() : null,
        ]);
    }

    private function user(string $role): User
    {
        $user = new User(['name' => 'Utilizador de teste', 'email' => $role.'@example.test', 'password' => 'unused']);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
