@extends('layouts.admin')

@section('content')
<div style="max-width:1100px;margin:0 auto;">
    <h1 style="font-size:1.6rem;font-weight:700;color:#1e3a5f;margin-bottom:6px;">Resultados de Admissão</h1>
    <p style="color:#64748b;margin-bottom:24px;">
        Define o número de vagas por curso/período e calcula quem fica admitido com base na nota de exame,
        respeitando a reserva de 3% de vagas para cada categoria especial (que concorrem só entre si).
    </p>

    @if(session('success'))
    <div style="background:#dcfce7;color:#15803d;padding:10px 16px;border-radius:8px;margin-bottom:16px;font-weight:600;">{{ session('success') }}</div>
    @endif

    <div style="background:#fff;padding:16px;border-radius:10px;margin-bottom:20px;">
        <form method="GET" action="{{ route('admin.resultados.index') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <label for="cycle">Edição de admissão</label>
            <select id="cycle" name="cycle" onchange="this.form.submit()">
                @foreach($cycles as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $cycle->id)>{{ $option->code }}{{ $option->active_key ? ' (activa)' : '' }}</option>
                @endforeach
            </select>
            <button type="submit">Ver</button>
        </form>
        @if($cycle->code === 'LEGADO')
            <p>Os registos anteriores à migração foram associados à edição LEGADO. Confirme a edição real antes de abrir uma nova.</p>
            <form method="POST" action="{{ route('admin.resultados.edicoes.identify', $cycle) }}" style="display:inline-flex;gap:8px;">
                @csrf
                <input name="code" placeholder="2026/2027" pattern="[0-9]{4}/[0-9]{4}" required>
                <button type="submit" onclick="return confirm('Confirmou que todos os registos anteriores pertencem a esta edição?')">Identificar edição anterior</button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.resultados.edicoes.store') }}" style="display:inline-flex;gap:8px;margin-top:10px;">
            @csrf
            <input name="code" placeholder="2027/2028" pattern="[0-9]{4}/[0-9]{4}" required>
            <button type="submit">Criar edição</button>
        </form>
        @if(!$cycle->active_key)
            <form method="POST" action="{{ route('admin.resultados.edicoes.activate', $cycle) }}" style="display:inline-block;">
                @csrf
                <button type="submit" onclick="return confirm('Activar esta edição para novas candidaturas?')">Activar {{ $cycle->code }}</button>
            </form>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.resultados.vagas') }}">
        @csrf
        <input type="hidden" name="cycle_id" value="{{ $cycle->id }}">
        <div style="overflow-x:auto;background:#fff;border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,0.06);">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th style="text-align:left;padding:10px 14px;">Curso</th>
                    <th style="text-align:left;padding:10px 14px;">Período</th>
                    <th style="text-align:center;padding:10px 14px;">Vagas</th>
                    <th style="text-align:center;padding:10px 14px;">Candidatos</th>
                    <th style="text-align:center;padding:10px 14px;">Estado</th>
                    <th style="text-align:center;padding:10px 14px;">Admitidos</th>
                    <th style="text-align:center;padding:10px 14px;">Acções</th>
                </tr>
            </thead>
            <tbody>
                @foreach($linhas as $linha)
                <tr style="border-top:1px solid #e2e8f0;">
                    <td style="padding:10px 14px;">{{ $linha['curso'] }}</td>
                    <td style="padding:10px 14px;">{{ $linha['periodo'] === 'pos-laboral' ? 'Pós-Laboral' : 'Regular' }}</td>
                    <td style="padding:10px 14px;text-align:center;">
                        <input type="number" min="0" name="vagas[{{ $linha['curso'] }}|{{ $linha['periodo'] }}]" value="{{ $linha['vagas'] }}" @disabled(!$cycle->active_key) style="width:80px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px;text-align:center;">
                    </td>
                    <td style="padding:10px 14px;text-align:center;">{{ $linha['totalCandidatos'] }}</td>
                    <td style="padding:10px 14px;text-align:center;">
                        @if($linha['publicado'])
                            <span style="background:#dbeafe;color:#1e3a8a;padding:3px 10px;border-radius:999px;font-size:0.82rem;font-weight:600;white-space:nowrap;">Publicado</span>
                        @elseif($linha['calculado'])
                            <span style="background:#dcfce7;color:#15803d;padding:3px 10px;border-radius:999px;font-size:0.82rem;font-weight:600;white-space:nowrap;">Calculado</span>
                        @else
                            <span style="background:#fef3c7;color:#b45309;padding:3px 10px;border-radius:999px;font-size:0.82rem;font-weight:600;white-space:nowrap;">Por calcular</span>
                        @endif
                    </td>
                    <td style="padding:10px 14px;text-align:center;">{{ $linha['admitidos'] }}</td>
                    <td style="padding:10px 14px;text-align:center;white-space:nowrap;">
                        <a href="{{ route('admin.resultados.show', ['cycle' => $cycle->id, 'curso' => $linha['curso'], 'periodo' => $linha['periodo']]) }}" style="color:#1565c0;font-weight:600;text-decoration:none;">Ver / Calcular</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        @if($cycle->active_key)<button type="submit" style="margin-top:16px;background:#1e3a5f;color:#fff;border:none;border-radius:8px;padding:10px 20px;font-weight:700;cursor:pointer;">Guardar vagas</button>@endif
    </form>
</div>
@endsection
