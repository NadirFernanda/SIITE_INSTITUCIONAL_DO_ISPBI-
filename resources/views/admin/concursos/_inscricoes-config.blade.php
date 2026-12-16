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
</div>
