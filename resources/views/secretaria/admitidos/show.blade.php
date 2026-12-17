@extends('layouts.secretaria')

@section('content')
<div style="max-width:1000px;margin:auto;">
    <a href="{{ route('secretaria.admitidos.index') }}" style="color:#1e3a5f;">← Candidatos admitidos</a>
    <h1 style="color:#1e3a5f;">Primeira matrícula — {{ $candidatura->nome }}</h1>
    @foreach(['success','error'] as $flash)
        @if(session($flash))<p style="padding:12px;background:{{ $flash === 'success' ? '#dcfce7' : '#fee2e2' }};">{{ session($flash) }}</p>@endif
    @endforeach

    @include('partials.matricula-inicial-dados')

    <section style="background:white;border:1px solid #e2e8f0;border-radius:12px;padding:20px;">
        <h2 style="color:#1e3a5f;">Pagamento da primeira matrícula</h2>
        <p>Verifique o pagamento no sistema de pagamentos separado, usando o BI apresentado acima.</p>
        @if($candidatura->matricula_pagamento_confirmado_em)
            <p><strong>Confirmado em {{ $candidatura->matricula_pagamento_confirmado_em->format('d/m/Y H:i') }}.</strong> O candidato está disponível para o DAAC.</p>
            @if(!$candidatura->matricula_aprovada_em)
                <form method="POST" action="{{ route('secretaria.admitidos.cancelar-pagamento', $candidatura) }}">
                    @csrf
                    <button type="submit" onclick="return confirm('Cancelar esta confirmação de pagamento?')" style="padding:10px;background:#b91c1c;color:white;border:0;border-radius:8px;">Cancelar confirmação</button>
                </form>
            @endif
        @else
            <form method="POST" action="{{ route('secretaria.admitidos.confirmar-pagamento', $candidatura) }}">
                @csrf
                <button type="submit" onclick="return confirm('O pagamento da primeira matrícula foi verificado no sistema de pagamentos?')" style="padding:10px;background:#166534;color:white;border:0;border-radius:8px;">Confirmar pagamento da matrícula</button>
            </form>
        @endif
    </section>
</div>
@endsection
