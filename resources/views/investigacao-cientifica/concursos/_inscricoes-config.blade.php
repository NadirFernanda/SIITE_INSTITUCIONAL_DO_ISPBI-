<div style="border-top:1px solid #e2e8f0;padding-top:18px;display:flex;flex-direction:column;gap:14px;">
    <div>
        <label style="display:flex;align-items:center;gap:10px;font-size:0.9rem;font-weight:600;color:#1e3a5f;">
            <input type="checkbox" name="aceita_inscricoes" value="1" {{ old('aceita_inscricoes', $concurso->aceita_inscricoes ?? false) ? 'checked' : '' }}>
            Aceitar inscrições neste concurso
        </label>
        <p style="color:#64748b;font-size:0.82rem;margin:5px 0 0 25px;">As inscrições são guardadas separadamente das candidaturas académicas. O concurso tem de estar publicado.</p>
    </div>
    <div>
        <label for="inscricoes_ate" style="display:block;font-size:0.875rem;font-weight:600;color:#374151;margin-bottom:6px;">Prazo final das inscrições</label>
        <input id="inscricoes_ate" type="date" name="inscricoes_ate" value="{{ old('inscricoes_ate', isset($concurso) ? optional($concurso->inscricoes_ate)->format('Y-m-d') : '') }}"
               style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:10px 14px;font-size:0.95rem;color:#1a202c;">
        <p style="color:#64748b;font-size:0.82rem;margin:5px 0 0;">Opcional. Sem data, as inscrições ficam abertas até desativar esta opção.</p>
    </div>
    <div style="border-top:1px solid #e2e8f0;padding-top:18px;">
        <label for="perfil_documental" style="display:block;font-size:0.875rem;font-weight:600;color:#374151;margin-bottom:6px;">Modelo de documentos</label>
        <select id="perfil_documental" name="perfil_documental" style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:10px 14px;background:#fff;">
            <option value="geral" @selected(old('perfil_documental', $concurso->perfil_documental ?? 'geral') === 'geral')>Concurso geral</option>
            <option value="docente" @selected(old('perfil_documental', $concurso->perfil_documental ?? 'geral') === 'docente')>Concurso docente</option>
        </select>
        <p style="color:#64748b;font-size:0.82rem;margin:6px 0 0;">As listas são sugestões. Confirme os documentos obrigatórios no edital deste concurso.</p>
    </div>
    <div>
        <label for="documentos_exigidos" style="display:block;font-size:0.875rem;font-weight:600;color:#374151;margin-bottom:6px;">Documentos exigidos ao candidato</label>
        <textarea id="documentos_exigidos" name="documentos_exigidos" rows="7" maxlength="2000" style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:10px 14px;font:inherit;resize:vertical;">{{ old('documentos_exigidos', isset($concurso) ? implode("\n", $concurso->documentos_exigidos ?? []) : implode("\n", \App\Support\ConcursoDocumentos::sugestoes('geral'))) }}</textarea>
        <p style="color:#64748b;font-size:0.82rem;margin:6px 0 0;">Um documento por linha, até 12. Cada linha gera um campo obrigatório para anexar um PDF de até 10 MB. Acrescente comprovativos de serviço, produção científica, reconhecimento de estudos ou documentos específicos somente quando o edital os exigir.</p>
        <button type="button" id="aplicar-documentos" style="margin-top:9px;padding:7px 12px;border:1px solid #1e3a5f;border-radius:7px;background:#fff;color:#1e3a5f;font-weight:600;cursor:pointer;">Aplicar lista sugerida</button>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const perfil = document.getElementById('perfil_documental');
    const lista = document.getElementById('documentos_exigidos');
    const sugestoes = {
        geral: @json(implode("\n", \App\Support\ConcursoDocumentos::sugestoes('geral'))),
        docente: @json(implode("\n", \App\Support\ConcursoDocumentos::sugestoes('docente')))
    };
    let anterior = perfil.value;
    perfil.addEventListener('change', function () {
        if (!lista.value.trim() || lista.value.trim() === sugestoes[anterior]) lista.value = sugestoes[perfil.value];
        anterior = perfil.value;
    });
    document.getElementById('aplicar-documentos').addEventListener('click', function () {
        lista.value = sugestoes[perfil.value];
    });
});
</script>
@endpush
