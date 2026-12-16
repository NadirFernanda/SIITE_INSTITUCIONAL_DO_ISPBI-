<?php

use App\Models\Concurso;
use App\Models\ConcursoInscricao;
use App\Models\Project;
use App\Models\RevistaSubmission;
use App\Models\User;
use App\Support\ConcursoDocumentoInspector;
use App\Support\ConcursoPdfSecurity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
});

function concursoAberto(): Concurso
{
    return Concurso::create([
        'title' => 'Concurso Docente',
        'status' => 'published',
        'aceita_inscricoes' => true,
        'inscricoes_ate' => now()->addDays(2)->toDateString(),
    ]);
}

function utilizadorConcurso(string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    return $user;
}

function simularInspecaoDocumentos(array $resultados): void
{
    $security = Mockery::mock(ConcursoPdfSecurity::class);
    $security->shouldReceive('scan')->andReturn(true);
    app()->instance(ConcursoPdfSecurity::class, $security);
    $inspector = Mockery::mock(ConcursoDocumentoInspector::class);
    $inspector->shouldReceive('inspect')->once()->andReturn($resultados);
    app()->instance(ConcursoDocumentoInspector::class, $inspector);
}

test('o departamento pede apenas os documentos escolhidos e o candidato substitui sem nova inscrição', function () {
    Storage::fake('local');
    Mail::fake();
    $concurso = concursoAberto();
    $inscricao = $concurso->inscricoes()->create([
        'nome' => 'Ana Silva', 'bi' => '123456789LA001', 'email' => 'ana@example.test',
        'telefone' => '923000000', 'documento_path' => 'concursos/inscricoes/antigo-bi.pdf',
        'documento_nome' => 'antigo-bi.pdf', 'estado' => 'revisao_documental',
        'documentos' => [
            ['nome' => 'Bilhete de Identidade', 'path' => 'concursos/inscricoes/antigo-bi.pdf', 'ficheiro' => 'antigo-bi.pdf'],
            ['nome' => 'Certificado de habilitações', 'path' => 'concursos/inscricoes/certificado.pdf', 'ficheiro' => 'certificado.pdf'],
        ],
    ]);
    Storage::disk('local')->put('concursos/inscricoes/antigo-bi.pdf', '%PDF-antigo');
    Storage::disk('local')->put('concursos/inscricoes/certificado.pdf', '%PDF-certificado');

    $this->actingAs(utilizadorConcurso('investigacao_cientifica'))
        ->post(route('investigacao.concursos.inscricoes.pedir-substituicao', [$concurso, $inscricao]), [
            'documentos' => ['0'], 'motivo' => 'Envie o BI completo.',
        ])->assertRedirect();
    $inscricao->refresh();
    expect($inscricao->estado)->toBe('aguarda_documentos');
    expect($inscricao->documentos_para_substituir)->toBe([0]);
    Mail::assertSent(\App\Mail\ConcursoDocumentosSubstituicao::class, 1);
    $email = Mail::sent(\App\Mail\ConcursoDocumentosSubstituicao::class)->first();
    expect($email->render())->toContain('Bilhete de Identidade');
    $token = basename(parse_url($email->url, PHP_URL_PATH));

    $this->get(route('concursos.inscricoes.substituir.show', [$inscricao, 'token-invalido']))->assertNotFound();
    $this->get($email->url)->assertOk()->assertSee('Bilhete de Identidade')->assertDontSee('name="documentos[1]"', false);
    simularInspecaoDocumentos([['text' => 'República de Angola Bilhete de Identidade 123456789LA001 de Ana Silva', 'blank_page' => null]]);
    $this->post(route('concursos.inscricoes.substituir.store', [$inscricao, $token]), [
        'documentos' => [0 => UploadedFile::fake()->create('bi-corrigido.pdf', 100, 'application/pdf')],
    ])->assertRedirect(route('trabalhe-conosco'));

    $inscricao->refresh();
    expect($inscricao->estado)->toBe('em_analise');
    expect($inscricao->documentos[1]['path'])->toBe('concursos/inscricoes/certificado.pdf');
    expect($inscricao->documentos[0]['path'])->not->toBe('concursos/inscricoes/antigo-bi.pdf');
    Storage::disk('local')->assertMissing('concursos/inscricoes/antigo-bi.pdf');
    Storage::disk('local')->assertExists($inscricao->documentos[0]['path']);
    $this->assertDatabaseCount('concurso_inscricoes', 1);
    $this->get($email->url)->assertNotFound();
});

test('inscrições públicas são guardadas fora das candidaturas académicas', function () {
    Storage::fake('local');
    $concurso = concursoAberto();
    simularInspecaoDocumentos([['text' => 'Documentos de candidatura completos e legíveis.', 'ink_ratio' => 0.02]]);

    $this->get(route('concursos.inscricao.create', $concurso))
        ->assertOk()->assertSee('Concurso Docente');

    $this->post(route('concursos.inscricao.store', $concurso), [
        'nome' => 'Ana Silva',
        'bi' => '123456789LA001',
        'email' => 'ana@example.test',
        'telefone' => '923000000',
        'documento' => UploadedFile::fake()->create('dossier.pdf', 100, 'application/pdf'),
        'consentimento' => '1',
    ])->assertRedirect(route('trabalhe-conosco'));

    $inscricao = ConcursoInscricao::sole();
    expect($inscricao->concurso_id)->toBe($concurso->id);
    expect($inscricao->estado)->toBe('recebida');
    Storage::disk('local')->assertExists($inscricao->documento_path);
    $this->assertDatabaseMissing('candidaturas', ['bi' => '123456789LA001']);

    $this->post(route('concursos.inscricao.store', $concurso), [
        'nome' => 'Ana Silva', 'bi' => '123456789LA001',
        'email' => 'ana@example.test', 'telefone' => '923000000',
        'documento' => UploadedFile::fake()->create('dossier.pdf', 100, 'application/pdf'),
        'consentimento' => '1',
    ])->assertSessionHasErrors('bi');
});

test('concurso com lista documental recebe PDFs separados e protege cada ficheiro', function () {
    Storage::fake('local');
    $concurso = concursoAberto();
    $concurso->update([
        'perfil_documental' => 'docente',
        'documentos_exigidos' => ['Bilhete de Identidade', 'Certificado de habilitações', 'Curriculum Vitae documentado'],
    ]);

    $dados = [
        'nome' => 'Ana Silva',
        'bi' => '123456789LA001',
        'email' => 'ana@example.test',
        'telefone' => '923000000',
        'consentimento' => '1',
        'documentos' => [
            UploadedFile::fake()->create('bi.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->create('habilitacoes.pdf', 100, 'application/pdf'),
        ],
    ];

    $this->get(route('concursos.inscricao.create', $concurso))
        ->assertOk()->assertSee('Curriculum Vitae documentado');
    $this->post(route('concursos.inscricao.store', $concurso), $dados)
        ->assertSessionHasErrors('documentos.2');
    $this->assertDatabaseCount('concurso_inscricoes', 0);

    $dados['documentos'] = [
        UploadedFile::fake()->create('bi.pdf', 100, 'application/pdf'),
        UploadedFile::fake()->create('habilitacoes.pdf', 100, 'application/pdf'),
        UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
    ];
    simularInspecaoDocumentos([
        ['text' => 'República de Angola Bilhete de Identidade 123456789LA001 de Ana Silva', 'blank_page' => null],
        ['text' => 'Certificado de habilitações de conclusão do curso', 'ink_ratio' => 0.03],
        ['text' => 'Curriculum Vitae com experiência profissional', 'ink_ratio' => 0.02],
    ]);
    $this->post(route('concursos.inscricao.store', $concurso), $dados)
        ->assertRedirect(route('trabalhe-conosco'));

    $inscricao = ConcursoInscricao::sole();
    expect($inscricao->documentos)->toHaveCount(3);
    foreach ($inscricao->documentos as $documento) {
        Storage::disk('local')->assertExists($documento['path']);
    }

    $download = route('investigacao.concursos.inscricoes.documentos', [$concurso, $inscricao, 2]);
    $this->get($download)->assertRedirect(route('investigacao.login'));
    $this->actingAs(utilizadorConcurso('investigacao_cientifica'))->get($download)->assertOk();
    $this->get(route('investigacao.concursos.inscricoes.documentos', [$concurso, $inscricao, 3]))->assertNotFound();
});

test('PDF em branco e documento colocado no campo errado são recusados antes de guardar a inscrição', function () {
    Storage::fake('local');
    $concurso = concursoAberto();
    $concurso->update(['documentos_exigidos' => ['Bilhete de Identidade', 'Certificado de habilitações']]);
    $dados = [
        'nome' => 'Ana Silva', 'bi' => '123456789LA001', 'email' => 'ana@example.test',
        'telefone' => '923000000', 'consentimento' => '1',
        'documentos' => [
            UploadedFile::fake()->create('bi.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->create('certificado.pdf', 100, 'application/pdf'),
        ],
    ];
    simularInspecaoDocumentos([
        ['text' => '', 'blank_page' => 2],
        ['text' => 'República de Angola Bilhete de Identidade de Ana Silva', 'ink_ratio' => 0.04],
    ]);

    $this->post(route('concursos.inscricao.store', $concurso), $dados)
        ->assertSessionHasErrors(['documentos.0', 'documentos.1']);
    $this->assertDatabaseCount('concurso_inscricoes', 0);
    expect(Storage::disk('local')->allFiles('concursos/inscricoes'))->toBe([]);
});

test('o departamento configura os documentos exigidos em cada concurso', function () {
    $this->actingAs(utilizadorConcurso('investigacao_cientifica'))
        ->post(route('investigacao.concursos.store'), [
            'title' => 'Concurso Docente 2026',
            'status' => 'draft',
            'area' => 'Docente',
            'documentos_exigidos' => "Bilhete de Identidade\nDiploma académico\nCurriculum Vitae documentado",
            'aceita_inscricoes' => '1',
        ])->assertRedirect(route('investigacao.concursos.index'));

    $concurso = Concurso::sole();
    expect($concurso->area)->toBe('Docente');
    expect($concurso->perfil_documental)->toBe('docente');
    expect($concurso->documentos_exigidos)->toBe([
        'Bilhete de Identidade', 'Diploma académico', 'Curriculum Vitae documentado',
    ]);
});

test('cada concurso exige uma das duas carreiras e sugere os documentos correspondentes', function () {
    $this->actingAs(utilizadorConcurso('investigacao_cientifica'));

    $this->post(route('investigacao.concursos.store'), [
        'title' => 'Concurso sem carreira', 'status' => 'draft',
    ])->assertSessionHasErrors('area');
    $this->post(route('investigacao.concursos.store'), [
        'title' => 'Concurso técnico', 'status' => 'draft', 'area' => 'Técnico Administrativo',
    ])->assertSessionHasErrors('area');

    $this->post(route('investigacao.concursos.store'), [
        'title' => 'Concurso de Investigação', 'status' => 'draft', 'area' => 'Investigação Científica',
    ])->assertRedirect(route('investigacao.concursos.index'));

    $concurso = Concurso::sole();
    expect($concurso->perfil_documental)->toBe('investigacao');
    expect($concurso->documentos_exigidos)->toContain('Comprovativo de produção científica');

    $this->put(route('investigacao.concursos.update', $concurso), [
        'title' => 'Concurso Docente', 'status' => 'draft', 'area' => 'Docente',
    ])->assertRedirect(route('investigacao.concursos.index'));
    $concurso->refresh();
    expect($concurso->perfil_documental)->toBe('docente');
    expect($concurso->documentos_exigidos)->not->toContain('Comprovativo de produção científica');
});

test('as listas pública e do departamento filtram concursos pela carreira', function () {
    $docente = concursoAberto();
    $docente->update(['title' => 'Vaga Docente', 'area' => 'Docente']);
    $investigacao = concursoAberto();
    $investigacao->update(['title' => 'Vaga Investigação', 'area' => 'Investigação Científica']);

    $this->get(route('trabalhe-conosco', ['carreira' => 'docente']))
        ->assertOk()->assertSee('Vaga Docente')->assertDontSee('Vaga Investigação');
    $this->get(route('trabalhe-conosco', ['carreira' => 'investigacao']))
        ->assertOk()->assertSee('Vaga Investigação')->assertDontSee('Vaga Docente');

    $this->actingAs(utilizadorConcurso('investigacao_cientifica'))
        ->get(route('investigacao.concursos.index', ['carreira' => 'Investigação Científica']))
        ->assertOk()->assertSee('Vaga Investigação')->assertDontSee('Vaga Docente');
});

test('concursos fechados ou em rascunho não recebem inscrições', function () {
    $concurso = concursoAberto();
    $concurso->update(['inscricoes_ate' => now()->subDay()->toDateString()]);
    $this->get(route('concursos.inscricao.create', $concurso))->assertNotFound();
    $this->post(route('concursos.inscricao.store', $concurso))->assertNotFound();

    $concurso->update(['inscricoes_ate' => null, 'status' => 'draft']);
    $this->get(route('concursos.inscricao.create', $concurso))->assertNotFound();
});

test('apenas o departamento e administradores gerem e descarregam documentos de concursos', function () {
    Storage::fake('local');
    $concurso = concursoAberto();
    $inscricao = $concurso->inscricoes()->create([
        'nome' => 'Ana Silva', 'bi' => '123456789LA001',
        'email' => 'ana@example.test', 'telefone' => '923000000',
        'documento_path' => 'concursos/inscricoes/test.pdf',
        'documento_nome' => 'test.pdf',
    ]);
    Storage::disk('local')->put($inscricao->documento_path, '%PDF-test');

    $this->get(route('investigacao.concursos.inscricoes.index', $concurso))->assertRedirect(route('investigacao.login'));
    $this->actingAs(utilizadorConcurso('alumni'))
        ->get(route('investigacao.concursos.inscricoes.documento', [$concurso, $inscricao]))
        ->assertForbidden();

    $this->actingAs(utilizadorConcurso('investigacao_cientifica'))
        ->get(route('investigacao.concursos.inscricoes.index', $concurso))
        ->assertOk()->assertSee('Ana Silva');
    $this->patch(route('investigacao.concursos.inscricoes.update', [$concurso, $inscricao]), [
        'estado' => 'em_analise',
    ])->assertRedirect();
    expect($inscricao->fresh()->estado)->toBe('em_analise');
    $this->get(route('investigacao.concursos.inscricoes.documento', [$concurso, $inscricao]))->assertOk();
});

test('o Departamento de Investigação Científica tem painel próprio e o administrador conserva acesso', function () {
    $this->get(route('investigacao.login'))->assertOk()->assertSee('Departamento de Investigação Científica');
    $this->get('/admin/concursos')->assertRedirect(route('login'));

    $admin = utilizadorConcurso('admin');
    $this->actingAs($admin)->get(route('investigacao.concursos.index'))->assertOk();
    $this->get('/admin/concursos')->assertRedirect(route('investigacao.concursos.index'));
    $this->get(route('admin.usuarios'))->assertOk();
    $this->get(route('admin.projects.index'))->assertOk();
    $this->get(route('admin.revistas'))->assertOk();

    $gestor = utilizadorConcurso('investigacao_cientifica');
    $this->actingAs($gestor)->get(route('investigacao.concursos.index'))->assertOk();
    $this->get(route('investigacao.projects.index'))->assertOk();
    $this->get(route('investigacao.revistas'))->assertOk();
    $this->get('/admin/candidaturas')->assertRedirect(route('login'));
});

test('o login próprio aceita o gestor científico e o administrador mas recusa outros perfis', function () {
    $gestor = utilizadorConcurso('investigacao_cientifica');
    $this->post(route('investigacao.login.store'), [
        'email' => $gestor->email, 'password' => 'password',
    ])->assertRedirect(route('investigacao.dashboard'));

    $this->post(route('investigacao.logout'))->assertRedirect(route('investigacao.login'));

    $admin = utilizadorConcurso('admin');
    $this->post(route('investigacao.login.store'), [
        'email' => $admin->email, 'password' => 'password',
    ])->assertRedirect(route('investigacao.dashboard'));
    $this->post(route('investigacao.logout'))->assertRedirect(route('investigacao.login'));

    $tecnico = utilizadorConcurso('tecnico');
    $this->post(route('investigacao.login.store'), [
        'email' => $tecnico->email, 'password' => 'password',
    ])->assertSessionHasErrors('email');
    $this->get(route('investigacao.concursos.index'))->assertRedirect(route('investigacao.login'));
});

test('o administrador pode criar uma conta para o Departamento de Investigação Científica', function () {
    $this->actingAs(utilizadorConcurso('admin'))
        ->post(route('admin.usuarios.store'), [
            'name' => 'Gestora Científica',
            'email' => 'investigacao@example.test',
            'password' => 'SenhaSegura123',
            'password_confirmation' => 'SenhaSegura123',
            'role' => 'investigacao_cientifica',
        ])->assertRedirect(route('admin.usuarios'));

    $this->assertDatabaseHas('users', [
        'email' => 'investigacao@example.test',
        'role' => 'investigacao_cientifica',
    ]);
});

test('o departamento gere projectos e publica artigos existentes na revista', function () {
    $this->actingAs(utilizadorConcurso('investigacao_cientifica'))
        ->post(route('investigacao.projects.store'), [
            'title' => 'Estudo do Bié', 'status' => 'em_curso',
        ])->assertRedirect(route('investigacao.projects.index'));
    expect(Project::where('title', 'Estudo do Bié')->exists())->toBeTrue();

    $artigo = RevistaSubmission::create([
        'author' => 'Ana Silva',
        'title' => 'Artigo científico',
        'description' => 'Resumo do artigo',
        'link' => 'https://example.test/artigo',
        'status' => 'pending',
    ]);
    $this->post(route('investigacao.revistas.publish', $artigo->id))
        ->assertRedirect(route('investigacao.revistas'));
    expect($artigo->fresh()->status)->toBe('published');
    expect($artigo->fresh()->published_at)->not->toBeNull();
});
