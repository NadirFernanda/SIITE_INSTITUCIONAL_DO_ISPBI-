@extends('layouts.site')

@section('content')
<div class="institutional-page">

@include('partials.page-hero', [
    'title'      => 'Trabalhe Connosco',
    'subtitle'   => 'Faça parte da equipa do ISP-Bié — oportunidades abertas através de concursos públicos.',
    'breadcrumb' => 'Trabalhe Connosco',
    'ctaUrl'     => '/contactos',
    'ctaLabel'   => 'Contacte-nos',
])

  <!-- Introdução -->
  @if(session('status'))
    <div role="status" class="mt-6 rounded-lg border border-green-200 bg-green-50 p-5 text-green-900 font-semibold">{{ session('status') }}</div>
  @endif

  <section class="py-10 bg-white scroll-reveal">
    <div class="">
      <div class="max-w-3xl mx-auto text-center mb-12">
        <h2 class="text-3xl font-bold text-[#1e3a5f] mb-4">Concursos Públicos</h2>
        <p class="text-lg text-gray-700 leading-relaxed">
          O Instituto Superior Politécnico do Bié recruta seus colaboradores através de 
          <strong>concursos públicos</strong>, garantindo transparência e igualdade de oportunidades. 
          Os concursos são organizados pelas carreiras docente e de investigação científica.
          Acompanhe esta página para conhecer as vagas abertas e os requisitos de cada edital.
        </p>
      </div>
    </div>
  </section>

  <!-- Lista de Concursos -->
  <section class="py-12 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="mb-8 text-center">
        <h3 class="text-3xl font-bold text-[#1e3a5f]">Concursos Públicos</h3>
        <nav aria-label="Filtrar concursos por carreira" class="mt-5 flex flex-wrap justify-center gap-2">
          @foreach(['' => 'Todas as carreiras', 'docente' => 'Docente', 'investigacao' => 'Investigação Científica'] as $valor => $rotulo)
            <a href="{{ route('trabalhe-conosco', $valor === '' ? [] : ['carreira' => $valor]) }}" @if(request('carreira', '') === $valor) aria-current="page" @endif class="rounded-full border px-4 py-2 text-sm font-semibold {{ request('carreira', '') === $valor ? 'border-[#1e3a5f] bg-[#1e3a5f] text-white' : 'border-gray-300 bg-white text-[#1e3a5f]' }}">{{ $rotulo }}</a>
          @endforeach
        </nav>
      </div>

      @if($concursos->isEmpty())
        @if(Auth::check() && in_array(Auth::user()->role, ['investigacao_cientifica', 'admin'], true))
          <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded text-sm text-yellow-800">
            <strong>Diagnóstico (admin):</strong>
            Existem <strong>{{ $allCount }}</strong> concursos no painel administrativo, dos quais <strong>{{ $publishedCount }}</strong> estão marcados como "published".
            Atualmente nenhum concurso aparece como aberto nesta página. Verifique o campo <em>status</em> e a data <em>publish_at</em> em <a href="{{ route('investigacao.concursos.index') }}" class="underline">Departamento de Investigação Científica</a>.
          </div>
        @else
          <div class="bg-white p-6 rounded shadow text-center text-gray-700">
            No momento não há concursos disponíveis. Verifique novamente mais tarde ou inscreva-se para receber alertas.
          </div>
        @endif
      @else
        <div class="grid md:grid-cols-2 gap-6">
          @foreach($concursos as $c)
            <div class="bg-white rounded-lg shadow p-6 interactive-card hover:shadow-lg transition">
              @if(in_array($c->area, ['Docente', 'Investigação Científica'], true))
                <span class="mb-3 inline-block rounded-full bg-[#eaeff5] px-3 py-1 text-xs font-bold text-[#1e3a5f]">Carreira {{ $c->area === 'Docente' ? 'docente' : 'de investigação científica' }}</span>
              @endif
              <h4 class="text-xl font-semibold mb-2">{{ $c->title }}</h4>
              @if($c->summary)
                <p class="text-gray-700 mb-3">{{ $c->summary }}</p>
              @endif
              <p class="text-sm text-gray-500 mb-3">Publicado em: {{ $c->publish_at ? $c->publish_at->format('d/m/Y') : '-' }}</p>
              @if($c->attachments->isNotEmpty())
                <div class="space-y-2">
                  @foreach($c->attachments as $att)
                    @php
                      // Prefer external URL if the path is already absolute
                      $rawPath = $att->path ?? '';
                      if (preg_match('/^https?:\/\//i', $rawPath)) {
                          $href = $rawPath;
                      } else {
                          // Normalize any leading 'public/' and build a local relative storage path
                          $publicPath = preg_replace('#^public/#', '', $rawPath);
                          $href = '/storage/' . ltrim($publicPath, '/');
                      }
                    @endphp
                    <a href="{{ $href }}" class="inline-block text-sm text-[#1e3a5f] hover:text-[#a43a15] hover:underline" target="_blank" rel="noopener noreferrer">{{ $att->original_name }}</a>
                  @endforeach
                </div>
              @endif
              @if($c->inscricoesAbertas())
                <a href="{{ route('concursos.inscricao.create', $c) }}" class="inline-flex mt-4 px-5 py-2.5 rounded-lg bg-[#1e3a5f] text-white font-semibold hover:bg-[#0f1f3d]">Inscrever-me neste concurso</a>
                @if($c->inscricoes_ate)
                  <p class="text-sm text-gray-500 mt-2">Inscrições até {{ $c->inscricoes_ate->format('d/m/Y') }}</p>
                @endif
              @elseif($c->aceita_inscricoes && $c->inscricoes_ate && $c->inscricoes_ate->isPast())
                <p class="text-sm font-semibold text-gray-500 mt-3">Inscrições encerradas</p>
              @endif
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </section>

  <!-- Áreas de Recrutamento removidas conforme pedido -->

  <!-- Como Candidatar-se -->
  <section class="py-16 bg-white scroll-reveal">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <h2 class="text-3xl font-bold text-[#1e3a5f] mb-12 text-center">Processo de Concurso Público</h2>
      
      <div class="grid md:grid-cols-4 gap-8 mb-12">
        
        <div class="text-center interactive-card">
          <div class="w-16 h-16 bg-[#1e3a5f] rounded-full flex items-center justify-center mx-auto mb-4">
            <span class="text-white text-2xl font-bold">1</span>
          </div>
          <h3 class="text-xl font-bold text-[#1e3a5f] mb-3">Publicação do Edital</h3>
          <p class="text-gray-600">
            O concurso é divulgado publicamente em Diário da República, imprensa e no site do ISP-Bié.
          </p>
        </div>

        <div class="text-center interactive-card">
          <div class="w-16 h-16 bg-[#1e3a5f] rounded-full flex items-center justify-center mx-auto mb-4">
            <span class="text-white text-2xl font-bold">2</span>
          </div>
          <h3 class="text-xl font-bold text-[#1e3a5f] mb-3">Candidatura</h3>
          <p class="text-gray-600">
            Submeta a documentação exigida dentro do prazo estipulado no edital.
          </p>
        </div>

        <div class="text-center interactive-card">
          <div class="w-16 h-16 bg-[#1e3a5f] rounded-full flex items-center justify-center mx-auto mb-4">
            <span class="text-white text-2xl font-bold">3</span>
          </div>
          <h3 class="text-xl font-bold text-[#1e3a5f] mb-3">Provas e Avaliação</h3>
          <p class="text-gray-600">
            Realize as provas escritas, práticas e/ou entrevistas conforme o edital.
          </p>
        </div>

        <div class="text-center interactive-card">
          <div class="w-16 h-16 bg-[#1e3a5f] rounded-full flex items-center justify-center mx-auto mb-4">
            <span class="text-white text-2xl font-bold">4</span>
          </div>
          <h3 class="text-xl font-bold text-[#1e3a5f] mb-3">Resultado Final</h3>
          <p class="text-gray-600">
            A lista de aprovados é publicada e os selecionados são convocados para posse.
          </p>
        </div>

      </div>

      <!-- Documentação Necessária -->
      <div class="bg-[#1e3a5f] rounded-lg p-8 text-white interactive-card">
        <h3 class="text-2xl font-bold mb-3 text-center">Documentos que podem ser exigidos</h3>
        <p class="mb-6 text-center text-blue-100">Os documentos obrigatórios variam conforme a carreira e o edital de cada concurso. Consulte a lista no formulário da vaga.</p>
        <div class="grid md:grid-cols-2 gap-6">
          <ul class="space-y-3">
            <li class="flex items-start">
              <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              Bilhete de Identidade (cópia autenticada)
            </li>
            <li class="flex items-start">
              <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              Certificado de Habilitações Literárias
            </li>
            <li class="flex items-start">
              <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              Curriculum Vitae detalhado
            </li>
            <li class="flex items-start">
              <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              Certificado de Registo Criminal
            </li>
          </ul>
          <ul class="space-y-3">
            <li class="flex items-start">
              <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              Atestado Médico de Aptidão Física
            </li>
            <li class="flex items-start">
              <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              Comprovativo de Experiência Profissional
            </li>
            <li class="flex items-start">
              <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              Outros documentos específicos (conforme edital)
            </li>
          </ul>
        </div>
        <p class="text-center mt-6 text-sm opacity-90">
          âš ï¸ Consulte sempre o edital específico do concurso para a lista completa de documentos exigidos.
        </p>
      </div>
    </div>
  </section>

  <!-- Formulário de Alertas -->
  <section id="alertas" class="py-16 bg-gray-50 scroll-reveal">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="bg-white rounded-lg shadow-lg p-8 interactive-card">
        <h2 class="text-3xl font-bold text-[#1e3a5f] mb-6">Receber Alertas de Concursos</h2>
        <p class="text-gray-600 mb-8">
          Cadastre-se para receber notificações por email quando novos concursos públicos forem abertos no ISP-Bié.
        </p>

        <form id="alerts-form" class="space-y-6" method="POST" action="{{ route('alerts.subscribe') }}">
          @csrf

          <div id="alerts-messages" class="hidden mb-4"></div>

          <div class="grid md:grid-cols-2 gap-6">
            <div>
              <label for="alert_name" class="block text-sm font-semibold text-gray-700 mb-2">Nome Completo *</label>
              <input id="alert_name" name="name" type="text" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#F05A28] focus:border-transparent">
            </div>
            <div>
              <label for="alert_email" class="block text-sm font-semibold text-gray-700 mb-2">Email *</label>
              <input id="alert_email" name="email" type="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#F05A28] focus:border-transparent">
            </div>
          </div>

          <div>
            <label for="alert_phone" class="block text-sm font-semibold text-gray-700 mb-2">Telefone</label>
            <input id="alert_phone" name="phone" type="tel" placeholder="(244) 900 000 000" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#F05A28] focus:border-transparent">
          </div>

          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">Áreas de Interesse (selecione todas que se aplicam) *</label>
            <div class="space-y-2">
              <label class="flex items-center">
                <input name="interests[]" value="Docente" id="interesse_docente" type="checkbox" class="mr-2 rounded border-gray-300 text-[#F05A28] focus:ring-[#F05A28]">
                <span class="text-gray-700">Docente</span>
              </label>
              <label class="flex items-center">
                <input name="interests[]" value="Técnico Administrativo" id="interesse_tecnico" type="checkbox" class="mr-2 rounded border-gray-300 text-[#F05A28] focus:ring-[#F05A28]">
                <span class="text-gray-700">Técnico Administrativo</span>
              </label>
              <label class="flex items-center">
                <input name="interests[]" value="Técnico Especializado" id="interesse_tecnico_esp" type="checkbox" class="mr-2 rounded border-gray-300 text-[#F05A28] focus:ring-[#F05A28]">
                <span class="text-gray-700">Técnico Especializado (TI, Laboratórios, etc.)</span>
              </label>
              <label class="flex items-center">
                <input name="interests[]" value="Investigação Científica" id="interesse_pesquisa" type="checkbox" class="mr-2 rounded border-gray-300 text-[#F05A28] focus:ring-[#F05A28]">
                <span class="text-gray-700">Investigação Científica</span>
              </label>
            </div>
          </div>

          <div class="flex items-start">
            <input id="alert_privacy" name="consent" type="checkbox" required class="mt-1 mr-3">
            <label for="alert_privacy" class="text-sm text-gray-600">
              Autorizo o ISP-Bié a utilizar os meus dados pessoais para envio de alertas sobre concursos públicos,
              de acordo com a legislação de proteção de dados em vigor. *
            </label>
          </div>

          <button id="alerts-submit" type="submit" class="institutional-button w-full py-4 rounded-lg text-lg hover:shadow-lg transition-all">
            Cadastrar para Receber Alertas
          </button>
        </form>

        <noscript>
          <p class="text-sm text-gray-600 mt-3">Para inscrever-se, ative JavaScript ou use o botão abaixo para enviar o formulário.</p>
        </noscript>

      </div>
    </div>
  </section>

  <!-- Informações Adicionais -->
  <section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="bg-[#1e3a5f] rounded-2xl p-12 text-white">
        <div class="grid md:grid-cols-2 gap-8">
          
          <div>
            <h3 class="text-2xl font-bold mb-4">Departamento de Recursos Humanos</h3>
            <div class="space-y-3">
              <p class="flex items-start">
                <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-1" fill="currentColor" viewBox="0 0 20 20">
                  <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                  <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                </svg>
                <span>Email: dpto.rhas@isp-bie.ao</span>
              </p>
              <p class="flex items-start">
                <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-1" fill="currentColor" viewBox="0 0 20 20">
                  <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"/>
                </svg>
                <span>(244) 922 408 061</span>
              </p>
              <p class="flex items-start">
                <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-1" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                </svg>
                <span>Rua Padre Fidalgo entre Artur de Paiva e Francisco de Leite Cardoso S/N, Cuito, Bié</span>
              </p>
              <p class="flex items-start">
                <svg class="w-6 h-6 mr-3 flex-shrink-0 mt-1" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                </svg>
                <span>Atendimento: Segunda a Sexta, 8h00-17h00</span>
              </p>
            </div>
          </div>

          <div>
            <h3 class="text-2xl font-bold mb-4">O Que Oferecemos</h3>
            <ul class="space-y-3">
              <li class="flex items-start">
                <svg class="w-6 h-6 text-[#F05A28] mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                Ambiente de trabalho estimulante e colaborativo
              </li>
              <li class="flex items-start">
                <svg class="w-6 h-6 text-[#F05A28] mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                Oportunidades de formação contínua
              </li>
              <li class="flex items-start">
              
              <li class="flex items-start">
                <svg class="w-6 h-6 text-[#F05A28] mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                Desenvolvimento de carreira profissional
              </li>
              <li class="flex items-start">
                <svg class="w-6 h-6 text-[#F05A28] mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                Contribuição para o desenvolvimento da província
              </li>
            </ul>
          </div>

        </div>
      </div>
    </div>
  </section>

</div>{{-- /max-w-7xl wrapper --}}
@endsection

