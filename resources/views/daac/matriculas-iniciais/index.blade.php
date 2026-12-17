@extends('layouts.daac')

@section('content')
<div style="max-width:1100px;margin:auto;">
    <h1 style="color:#1e3a5f;">Primeiras matrículas</h1>
    <p style="color:#64748b;">Candidatos admitidos com pagamento da matrícula confirmado pela secretaria.</p>
    <form method="GET" action="{{ route('daac.matriculas-iniciais.index') }}" style="margin:20px 0;display:flex;gap:8px;">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Ficha, nome, BI ou contacto" style="flex:1;padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
        <button type="submit" style="padding:10px 18px;background:#1e3a5f;color:white;border:0;border-radius:8px;">Pesquisar</button>
    </form>
    <div style="overflow-x:auto;background:white;border:1px solid #e2e8f0;border-radius:12px;">
        <table style="width:100%;border-collapse:collapse;text-align:left;">
            <thead><tr><th style="padding:12px;">Ficha</th><th>Nome / BI</th><th>Curso</th><th>Pagamento</th><th>Decisão</th><th>Acção</th></tr></thead>
            <tbody>
                @forelse($candidaturas as $c)
                    <tr style="border-top:1px solid #e2e8f0;">
                        <td style="padding:12px;">{{ $c->id }}</td>
                        <td>{{ $c->nome }}<br>{{ $c->bi }}</td>
                        <td>{{ $c->curso }}</td>
                        <td>{{ $c->matricula_pagamento_confirmado_em?->format('d/m/Y H:i') }}</td>
                        <td>{{ $c->matricula_aprovada_em ? 'Aprovada' : ($c->matricula_rejeitada_em ? 'Rejeitada' : 'Por conferir') }}</td>
                        <td><a href="{{ route('daac.matriculas-iniciais.show', $c) }}" style="color:#1e3a5f;font-weight:700;">Conferir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="padding:25px;text-align:center;">Nenhuma primeira matrícula disponível.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:18px;">{{ $candidaturas->links('partials.pagination') }}</div>
</div>
@endsection
