@extends('layouts.investigacao-cientifica')

@section('content')
<div style="max-width:760px;margin:0 auto;padding:36px 24px 48px;">
    <a href="{{ route('investigacao.concursos.inscricoes.index', $concurso) }}" style="color:#1e3a5f;font-weight:600;text-decoration:none;font-size:0.9rem;">← Voltar às inscrições</a>
    <h1 style="font-size:1.7rem;font-weight:800;color:#1a202c;margin:20px 0 4px;">Inscrição de {{ $inscricao->nome }}</h1>
    <p style="color:#64748b;margin:0 0 24px;">{{ $concurso->title }} · Recebida em {{ $inscricao->created_at->format('d/m/Y H:i') }}</p>

    @if(session('status'))<div role="status" style="background:#f0fdf4;border:1px solid #86efac;color:#14532d;padding:12px 16px;border-radius:8px;margin-bottom:20px;">{{ session('status') }}</div>@endif
    @if(session('error'))<div role="alert" style="background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;padding:12px 16px;border-radius:8px;margin-bottom:20px;">{{ session('error') }}</div>@endif
    @if($errors->any())<div role="alert" style="background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;padding:12px 16px;border-radius:8px;margin-bottom:20px;"><ul style="margin:0;">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    @if($inscricao->documentos_em_revisao)
        <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:14px;padding:20px 24px;margin-bottom:20px;">
            <h2 style="font-size:1rem;color:#92400e;margin:0 0 10px;">Documentos para revisão manual</h2>
            <ul style="margin:0;padding-left:20px;color:#78350f;">
                @foreach($inscricao->documentos_em_revisao as $item)
                    @php $indiceRevisao = (int) str_replace('documentos.', '', $item['campo']); @endphp
                    <li><strong>{{ $inscricao->documentos[$indiceRevisao]['nome'] ?? 'Documentos de candidatura' }}:</strong> {{ $item['motivo'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if($inscricao->estado === 'aguarda_documentos')
        <div style="background:#eff6ff;border:1px solid #93c5fd;border-radius:14px;padding:20px 24px;margin-bottom:20px;color:#1e3a5f;">
            A aguardar os documentos pedidos ao candidato até {{ $inscricao->substituicao_expira_em?->format('d/m/Y') ?? 'à data indicada' }}.
        </div>
    @endif

    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:24px;margin-bottom:20px;">
        <h2 style="font-size:1rem;color:#1e3a5f;margin:0 0 18px;">Dados do candidato</h2>
        <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin:0;">
            <div><dt style="color:#64748b;font-size:0.8rem;">Nome</dt><dd style="margin:4px 0 0;font-weight:600;">{{ $inscricao->nome }}</dd></div>
            <div><dt style="color:#64748b;font-size:0.8rem;">BI</dt><dd style="margin:4px 0 0;font-weight:600;">{{ $inscricao->bi }}</dd></div>
            <div><dt style="color:#64748b;font-size:0.8rem;">Email</dt><dd style="margin:4px 0 0;font-weight:600;">{{ $inscricao->email }}</dd></div>
            <div><dt style="color:#64748b;font-size:0.8rem;">Telefone</dt><dd style="margin:4px 0 0;font-weight:600;">{{ $inscricao->telefone }}</dd></div>
        </dl>
        @if($inscricao->observacoes)<div style="border-top:1px solid #e2e8f0;margin-top:20px;padding-top:16px;"><strong style="color:#1e3a5f;">Observações</strong><p style="white-space:pre-wrap;color:#374151;">{{ $inscricao->observacoes }}</p></div>@endif
        @if($inscricao->documentos)
            <div style="border-top:1px solid #e2e8f0;margin-top:20px;padding-top:16px;">
                <strong style="color:#1e3a5f;">Documentos anexados</strong>
                <ul style="list-style:none;padding:0;margin:12px 0 0;display:flex;flex-direction:column;gap:8px;">
                    @foreach($inscricao->documentos as $indice => $documento)
                        <li><a href="{{ route('investigacao.concursos.inscricoes.documentos', [$concurso, $inscricao, $indice]) }}" style="color:#1e3a5f;font-weight:600;">{{ $documento['nome'] }}</a> <span style="color:#64748b;font-size:0.85rem;">({{ $documento['ficheiro'] }})</span></li>
                    @endforeach
                </ul>
            </div>
        @else
            <a href="{{ route('investigacao.concursos.inscricoes.documento', [$concurso, $inscricao]) }}" style="display:inline-block;margin-top:20px;background:#eaeff5;color:#1e3a5f;border-radius:8px;padding:10px 16px;text-decoration:none;font-weight:700;">Descarregar documentos (PDF)</a>
        @endif
    </div>

    <form method="POST" action="{{ route('investigacao.concursos.inscricoes.update', [$concurso, $inscricao]) }}" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:24px;">
        @csrf @method('PATCH')
        <label for="estado" style="display:block;font-weight:700;color:#1e3a5f;margin-bottom:10px;">Estado da inscrição</label>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <select id="estado" name="estado" style="flex:1;min-width:180px;border:1px solid #d1d5db;border-radius:8px;padding:10px 12px;background:#fff;">
                @if($inscricao->estado === 'aguarda_documentos')<option value="aguarda_documentos" selected disabled>Aguarda documentos</option>@endif
                @foreach(['recebida' => 'Recebida', 'revisao_documental' => 'Revisão documental', 'em_analise' => 'Em análise', 'aprovada' => 'Aprovada', 'rejeitada' => 'Rejeitada'] as $value => $label)
                    <option value="{{ $value }}" @selected($inscricao->estado === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button style="background:#1e3a5f;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-weight:700;cursor:pointer;">Guardar estado</button>
        </div>
    </form>

    <form method="POST" action="{{ route('investigacao.concursos.inscricoes.pedir-substituicao', [$concurso, $inscricao]) }}" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:24px;margin-top:20px;">
        @csrf
        <h2 style="font-size:1rem;color:#1e3a5f;margin:0 0 8px;">Pedir substituição de documentos</h2>
        <p style="color:#64748b;margin:0 0 16px;">O candidato receberá por email um link válido durante 14 dias. Selecione os documentos que precisa de corrigir.</p>
        @foreach(($inscricao->documentos ?: [['nome' => 'Documentos de candidatura']]) as $indice => $documento)
            <label style="display:block;margin:10px 0;color:#1a202c;"><input type="checkbox" name="documentos[]" value="{{ $indice }}" @checked(in_array((int) $indice, old('documentos', $inscricao->documentos_para_substituir ?? [])))> {{ $documento['nome'] }}</label>
        @endforeach
        <label for="motivo" style="display:block;font-weight:700;color:#1e3a5f;margin:18px 0 8px;">Orientação para o candidato</label>
        <textarea id="motivo" name="motivo" maxlength="2000" rows="3" style="display:block;width:100%;border:1px solid #d1d5db;border-radius:8px;padding:10px 12px;">{{ old('motivo', $inscricao->substituicao_motivo) }}</textarea>
        <button style="background:#1e3a5f;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-weight:700;cursor:pointer;margin-top:16px;">Enviar pedido ao candidato</button>
    </form>
</div>
@endsection
