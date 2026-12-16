@extends('layouts.site')

@section('title', 'Inscrição em Concurso Público')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-16">
    @include('partials.page-hero', [
        'title' => 'Inscrição em Concurso Público',
        'subtitle' => $concurso->title,
        'breadcrumb' => 'Concursos Públicos',
    ])

    <div class="mt-8 mb-6">
        <a href="{{ route('trabalhe-conosco') }}" class="text-sm font-semibold text-[#1e3a5f] hover:underline">← Voltar aos concursos</a>
    </div>

    @if(session('status'))
        <div role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 p-5 text-green-900 font-semibold">{{ session('status') }}</div>
    @else
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="bg-[#1e3a5f] px-6 py-5 text-white">
                <h2 class="text-xl font-bold">{{ $concurso->title }}</h2>
                @if(in_array($concurso->area, ['Docente', 'Investigação Científica'], true))
                    <p class="text-sm text-blue-100 mt-1">Carreira {{ $concurso->area === 'Docente' ? 'docente' : 'de investigação científica' }}</p>
                @endif
                @if($concurso->inscricoes_ate)
                    <p class="text-sm text-blue-100 mt-1">Inscrições até {{ $concurso->inscricoes_ate->format('d/m/Y') }}</p>
                @endif
            </div>
            <div class="p-6">
                <p class="text-sm text-gray-600 mb-6">Preencha os seus dados e anexe os documentos indicados abaixo. Confirme também as condições do edital deste concurso.</p>

                @if($errors->any())
                    <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-red-800">
                        <p class="font-semibold">Corrija os seguintes campos:</p>
                        <ul class="list-disc pl-5 mt-2 text-sm space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('concursos.inscricao.store', $concurso) }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label for="nome" class="block text-sm font-semibold text-gray-700 mb-1">Nome completo *</label>
                            <input id="nome" name="nome" type="text" value="{{ old('nome') }}" required maxlength="255" autocomplete="name" class="w-full rounded-lg border-gray-300 focus:border-[#1e3a5f] focus:ring-[#1e3a5f]">
                        </div>
                        <div>
                            <label for="bi" class="block text-sm font-semibold text-gray-700 mb-1">Número do BI *</label>
                            <input id="bi" name="bi" type="text" value="{{ old('bi') }}" required maxlength="40" class="w-full rounded-lg border-gray-300 focus:border-[#1e3a5f] focus:ring-[#1e3a5f]">
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-semibold text-gray-700 mb-1">Email *</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="w-full rounded-lg border-gray-300 focus:border-[#1e3a5f] focus:ring-[#1e3a5f]">
                        </div>
                        <div>
                            <label for="telefone" class="block text-sm font-semibold text-gray-700 mb-1">Telefone *</label>
                            <input id="telefone" name="telefone" type="tel" value="{{ old('telefone') }}" required maxlength="40" autocomplete="tel" class="w-full rounded-lg border-gray-300 focus:border-[#1e3a5f] focus:ring-[#1e3a5f]">
                        </div>
                    </div>
                    @if($concurso->documentos_exigidos)
                        <fieldset class="rounded-lg border border-gray-200 p-4 space-y-4">
                            <legend class="px-2 font-bold text-[#1e3a5f]">Documentos obrigatórios</legend>
                            @foreach($concurso->documentos_exigidos as $indice => $nome)
                                <div>
                                    <label for="documento-{{ $indice }}" class="block text-sm font-semibold text-gray-700 mb-1">{{ $nome }} *</label>
                                    <input id="documento-{{ $indice }}" name="documentos[{{ $indice }}]" type="file" accept=".pdf,application/pdf" required class="block w-full rounded-lg border border-gray-300 p-3 text-sm text-gray-700">
                                    <p class="text-xs text-gray-500 mt-1">PDF legível, máximo 10 MB e 100 páginas. Anexe apenas {{ $nome }}; o conteúdo será verificado antes de enviar a inscrição.</p>
                                </div>
                            @endforeach
                        </fieldset>
                    @else
                        <div>
                            <label for="documento" class="block text-sm font-semibold text-gray-700 mb-1">Documentos de candidatura em PDF * <span class="font-normal text-gray-500">(máximo 10 MB e 100 páginas)</span></label>
                            <input id="documento" name="documento" type="file" accept=".pdf,application/pdf" required class="block w-full rounded-lg border border-gray-300 p-3 text-sm text-gray-700">
                            <p class="text-xs text-gray-500 mt-1">Junte num único PDF os documentos pedidos no edital.</p>
                        </div>
                    @endif
                    <div>
                        <label for="observacoes" class="block text-sm font-semibold text-gray-700 mb-1">Observações <span class="font-normal text-gray-500">(opcional)</span></label>
                        <textarea id="observacoes" name="observacoes" rows="4" maxlength="2000" class="w-full rounded-lg border-gray-300 focus:border-[#1e3a5f] focus:ring-[#1e3a5f]">{{ old('observacoes') }}</textarea>
                    </div>
                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input name="consentimento" type="checkbox" value="1" required class="mt-1 rounded border-gray-300 text-[#1e3a5f]">
                        <span>Autorizo o tratamento dos meus dados e documentos para análise desta inscrição no concurso público. *</span>
                    </label>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-[#1e3a5f] px-6 py-3 text-white font-bold hover:bg-[#0f1f3d]">Enviar inscrição</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
