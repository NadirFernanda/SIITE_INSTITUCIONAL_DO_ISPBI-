@extends('layouts.investigacao-cientifica')

@section('content')
<div style="max-width:1080px;margin:0 auto;padding:36px 24px 48px;">
    <a href="{{ route('investigacao.concursos.index') }}" style="color:#1e3a5f;font-weight:600;text-decoration:none;font-size:0.9rem;">← Voltar aos concursos</a>
    <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:18px 0 26px;">
        <div>
            <h1 style="font-size:1.7rem;font-weight:800;color:#1a202c;margin:0 0 4px;">Inscrições no concurso</h1>
            <p style="color:#64748b;margin:0;">{{ $concurso->title }} · {{ $inscricoes->total() }} resultado(s)</p>
        </div>
        <a href="{{ route('investigacao.concursos.edit', $concurso) }}" style="background:#1e3a5f;color:white;border-radius:8px;padding:10px 16px;text-decoration:none;font-weight:600;">Editar concurso</a>
    </div>

    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:20px;">
        <input name="q" value="{{ request('q') }}" placeholder="Pesquisar nome, BI ou email" aria-label="Pesquisar inscrições" style="flex:1;min-width:220px;border:1px solid #d1d5db;border-radius:8px;padding:10px 12px;">
        <select name="estado" aria-label="Filtrar por estado" style="border:1px solid #d1d5db;border-radius:8px;padding:10px 12px;background:#fff;">
            <option value="">Todos os estados</option>
            @foreach(['recebida' => 'Recebida', 'revisao_documental' => 'Revisão documental', 'aguarda_documentos' => 'Aguarda documentos', 'em_analise' => 'Em análise', 'aprovada' => 'Aprovada', 'rejeitada' => 'Rejeitada'] as $value => $label)
                <option value="{{ $value }}" @selected(request('estado') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button style="background:#1e3a5f;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-weight:700;cursor:pointer;">Filtrar</button>
    </form>

    @if($inscricoes->isEmpty())
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:38px;text-align:center;color:#64748b;">Nenhuma inscrição encontrada neste concurso.</div>
    @else
        <div style="display:grid;gap:12px;">
            @foreach($inscricoes as $inscricao)
                <a href="{{ route('investigacao.concursos.inscricoes.show', [$concurso, $inscricao]) }}" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:17px 20px;text-decoration:none;color:#1a202c;">
                    <span><strong>{{ $inscricao->nome }}</strong><br><small style="color:#64748b;">BI {{ $inscricao->bi }} · {{ $inscricao->email }}</small></span>
                    <span style="display:flex;align-items:center;gap:15px;flex-wrap:wrap;"><small style="color:#64748b;">{{ $inscricao->created_at->format('d/m/Y H:i') }}</small><span style="background:#eaeff5;color:#1e3a5f;border-radius:20px;padding:5px 10px;font-size:0.8rem;font-weight:700;">{{ ['recebida'=>'Recebida','revisao_documental'=>'Revisão documental','aguarda_documentos'=>'Aguarda documentos','em_analise'=>'Em análise','aprovada'=>'Aprovada','rejeitada'=>'Rejeitada'][$inscricao->estado] ?? $inscricao->estado }}</span> →</span>
                </a>
            @endforeach
        </div>
        <div style="margin-top:20px;">{{ $inscricoes->links() }}</div>
    @endif
</div>
@endsection
