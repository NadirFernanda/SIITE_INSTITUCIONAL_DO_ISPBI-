@extends('layouts.site')

@section('content')
<div class="institutional-page">
    @include('partials.page-hero', [
        'title' => 'Resultados finais de admissão',
        'subtitle' => 'Consulte o resultado da sua candidatura.',
        'breadcrumb' => 'Resultados finais',
    ])
    <section class="max-w-2xl mx-auto px-4 py-12">
        <div class="bg-white rounded-xl shadow p-6 sm:p-8">
            <h1 class="text-2xl font-bold text-[#1e3a5f] mb-4">Consultar resultado</h1>
            <p class="text-gray-600 mb-6">Introduza o número da ficha e o BI indicado na candidatura. O resultado aparece depois da publicação oficial.</p>

            <form method="POST" action="{{ route('resultados.consultar') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="ficha" class="block font-semibold mb-1">Número da ficha</label>
                    <input id="ficha" name="ficha" type="number" min="1" required value="{{ old('ficha') }}" class="w-full rounded-lg border border-gray-300 p-3">
                    @error('ficha')<p class="text-red-700 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bi" class="block font-semibold mb-1">Bilhete de Identidade</label>
                    <input id="bi" name="bi" type="text" maxlength="14" required value="{{ old('bi') }}" class="w-full rounded-lg border border-gray-300 p-3">
                    @error('bi')<p class="text-red-700 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="rounded-lg bg-[#1e3a5f] px-6 py-3 font-semibold text-white">Consultar</button>
            </form>

            @if(request()->isMethod('post'))
                @if($candidatura)
                    <div class="mt-8 rounded-lg border border-blue-200 bg-blue-50 p-5" role="status">
                        <p class="font-semibold text-[#1e3a5f]">{{ $candidatura->nome }}</p>
                        <p>Curso: {{ $candidatura->curso }}</p>
                        <p>Edição: {{ $candidatura->admissionCycle?->code }}</p>
                        <p>Nota final: {{ number_format($candidatura->nota_final, 2, ',', '.') }}</p>
                        <p>Prova de admissão: <strong>{{ $candidatura->nota_final >= \App\Services\AdmissaoService::NOTA_MINIMA_POSITIVA ? 'Aprovado' : 'Reprovado' }}</strong></p>
                        <p class="font-bold mt-2">Admissão: {{ $candidatura->resultado_final === 'admitido' ? 'Admitido' : 'Não admitido' }}</p>
                        @if($candidatura->resultado_final !== 'admitido' && $candidatura->nota_final >= \App\Services\AdmissaoService::NOTA_MINIMA_POSITIVA)
                            <p class="text-sm mt-2">Aprovou na prova, mas não obteve vaga na lista de admissão.</p>
                        @endif
                    </div>
                @else
                    <p class="mt-8 rounded-lg border border-amber-200 bg-amber-50 p-4" role="status">Não foi encontrado um resultado final publicado para estes dados. Confirme o número da ficha e o BI ou aguarde a publicação oficial.</p>
                @endif
            @endif
        </div>
    </section>
</div>
@endsection
