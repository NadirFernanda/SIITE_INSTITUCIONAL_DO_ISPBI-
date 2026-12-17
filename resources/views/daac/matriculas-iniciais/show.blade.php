@extends('layouts.daac')

@section('content')
<div style="max-width:1000px;margin:auto;">
    <a href="{{ route('daac.matriculas-iniciais.index') }}" style="color:#1e3a5f;">← Primeiras matrículas</a>
    <h1 style="color:#1e3a5f;">Conferir primeira matrícula — {{ $candidatura->nome }}</h1>
    @if(session('success'))<p style="padding:12px;background:#dcfce7;">{{ session('success') }}</p>@endif
    @if($errors->any())<p style="padding:12px;background:#fee2e2;">{{ $errors->first() }}</p>@endif

    @include('partials.matricula-inicial-dados')

    @if($candidatura->matricula_aprovada_em)
        <section style="background:white;border:1px solid #e2e8f0;border-radius:12px;padding:20px;">
            <h2 style="color:#1e3a5f;">Actualização no Múltiplo</h2>
            <p>Estado: <strong>{{ match($candidatura->matricula_multiplo_estado) {
                'sincronizada' => 'Confirmada',
                'falhou' => 'Falhou',
                'aguarda_configuracao' => 'Aguarda configuração da integração',
                default => 'Pendente',
            } }}</strong></p>
            @if($candidatura->matricula_multiplo_referencia)<p>Referência: {{ $candidatura->matricula_multiplo_referencia }}</p>@endif
            @if($candidatura->matricula_multiplo_erro)<p style="color:#b91c1c;">{{ $candidatura->matricula_multiplo_erro }}</p>@endif
            @if($candidatura->matricula_multiplo_estado !== 'sincronizada')
                <form method="POST" action="{{ route('daac.matriculas-iniciais.reenviar', $candidatura) }}">
                    @csrf
                    <button type="submit" style="padding:10px;background:#1e3a5f;color:white;border:0;border-radius:8px;">Tentar sincronizar novamente</button>
                </form>
            @endif
        </section>
    @elseif($candidatura->matricula_rejeitada_em)
        <p style="padding:18px;background:#fee2e2;">Primeira matrícula rejeitada pelo DAAC: {{ $candidatura->matricula_motivo_rejeicao }}</p>
        <form method="POST" action="{{ route('daac.matriculas-iniciais.reabrir', $candidatura) }}">
            @csrf
            <button type="submit" onclick="return confirm('Reabrir esta primeira matrícula para nova conferência?')" style="padding:10px;background:#1e3a5f;color:white;border:0;border-radius:8px;">Reabrir para conferência</button>
        </form>
    @else
        <section style="background:white;border:1px solid #e2e8f0;border-radius:12px;padding:20px;margin-bottom:16px;">
            <h2 style="color:#1e3a5f;">Aprovação do DAAC</h2>
            <p>Confirme que conferiu todos os dados e o pagamento da primeira matrícula.</p>
            <form method="POST" action="{{ route('daac.matriculas-iniciais.aprovar', $candidatura) }}">
                @csrf
                <label><input type="checkbox" name="confirmar" value="1" required> Conferi os dados e aprovo a primeira matrícula em nome do DAAC.</label><br><br>
                <label for="ano_lectivo">Ano lectivo da primeira matrícula</label><br>
                <input id="ano_lectivo" name="ano_lectivo" type="text" pattern="[0-9]{4}/[0-9]{4}" placeholder="2026/2027" value="{{ old('ano_lectivo') }}" required style="padding:10px;border:1px solid #cbd5e1;border-radius:8px;margin:8px 0 16px;"><br>
                <button type="submit" onclick="return confirm('Aprovar esta primeira matrícula e enviar ao Múltiplo?')" style="padding:10px 18px;background:#166534;color:white;border:0;border-radius:8px;">Aprovar primeira matrícula</button>
            </form>
        </section>
        <section style="background:white;border:1px solid #e2e8f0;border-radius:12px;padding:20px;">
            <h2 style="color:#991b1b;">Rejeitar</h2>
            <form method="POST" action="{{ route('daac.matriculas-iniciais.rejeitar', $candidatura) }}">
                @csrf
                <label for="motivo">Motivo da rejeição</label><br>
                <textarea id="motivo" name="motivo" required maxlength="1000" style="width:100%;min-height:90px;border:1px solid #cbd5e1;border-radius:8px;padding:10px;"></textarea><br>
                <button type="submit" onclick="return confirm('Rejeitar esta primeira matrícula?')" style="padding:10px 18px;background:#b91c1c;color:white;border:0;border-radius:8px;">Rejeitar</button>
            </form>
        </section>
    @endif
</div>
@endsection
