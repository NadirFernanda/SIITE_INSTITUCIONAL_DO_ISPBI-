@extends('layouts.secretaria')

@section('content')
<div style="max-width:1100px;margin:0 auto;">
    <h1 style="font-size:1.5rem;color:#1e3a5f;margin-bottom:6px;">Candidatos admitidos</h1>
    <p style="color:#64748b;margin-bottom:22px;">Candidatos com resultado final publicado para a primeira matrícula.</p>

    <form method="GET" action="{{ route('secretaria.admitidos.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
        <select name="cycle" aria-label="Edição de admissão" style="padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
            <option value="">Todas as edições</option>
            @foreach($cycles as $option)
                <option value="{{ $option->id }}" @selected($cycle && $option->id === $cycle->id)>{{ $option->code }}</option>
            @endforeach
        </select>
        <input name="q" type="search" value="{{ request('q') }}" placeholder="Número da ficha, nome, BI, email ou telefone" style="flex:1;min-width:260px;padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
        <select name="curso" style="padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
            <option value="">Todos os cursos</option>
            @foreach(\App\Models\Candidatura::$cursos as $curso)
                <option value="{{ $curso }}" @selected(request('curso') === $curso)>{{ $curso }}</option>
            @endforeach
        </select>
        <button type="submit" style="background:#1e3a5f;color:white;padding:10px 20px;border:0;border-radius:8px;font-weight:700;">Pesquisar</button>
    </form>

    <div style="overflow-x:auto;background:white;border:1px solid #e2e8f0;border-radius:12px;">
        <table style="width:100%;border-collapse:collapse;text-align:left;">
            <thead style="background:#f8fafc;color:#475569;">
                <tr>
                    <th style="padding:13px;">Ficha</th>
                    <th style="padding:13px;">Edição</th>
                    <th style="padding:13px;">Nome</th>
                    <th style="padding:13px;">BI</th>
                    <th style="padding:13px;">Contacto</th>
                    <th style="padding:13px;">Curso / período</th>
                    <th style="padding:13px;">Resultado publicado</th>
                    <th style="padding:13px;">Pagamento da matrícula</th>
                    <th style="padding:13px;">Acção</th>
                </tr>
            </thead>
            <tbody>
                @forelse($admitidos as $c)
                    <tr style="border-top:1px solid #e2e8f0;">
                        <td style="padding:13px;">{{ $c->id }}</td>
                        <td style="padding:13px;">{{ $c->admissionCycle?->code }}</td>
                        <td style="padding:13px;">{{ $c->nome }}</td>
                        <td style="padding:13px;">{{ $c->bi }}</td>
                        <td style="padding:13px;">{{ $c->telefone }}@if($c->email)<br>{{ $c->email }}@endif</td>
                        <td style="padding:13px;">{{ $c->curso }}<br>{{ $c->periodo === 'pos-laboral' ? 'Pós-Laboral' : 'Regular' }}</td>
                        <td style="padding:13px;">{{ $c->resultado_publicado_em?->format('d/m/Y H:i') }}</td>
                        <td style="padding:13px;">{{ $c->matricula_pagamento_confirmado_em ? 'Confirmado' : 'Pendente' }}</td>
                        <td style="padding:13px;"><a href="{{ route('secretaria.admitidos.show', $c) }}" style="color:#1e3a5f;font-weight:700;">Ver / confirmar</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="padding:30px;text-align:center;color:#64748b;">Ainda não há candidatos admitidos com resultados finais publicados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:18px;">{{ $admitidos->links('partials.pagination') }}</div>
</div>
@endsection
