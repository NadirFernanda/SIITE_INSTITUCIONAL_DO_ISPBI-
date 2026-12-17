@php
    $campos = [
        'Identificação' => [
            'Número da ficha' => $candidatura->id,
            'Nome completo' => $candidatura->nome,
            'BI' => $candidatura->bi,
            'Data de nascimento' => $candidatura->data_nascimento?->format('d/m/Y'),
            'Sexo' => $candidatura->sexo,
            'Estado civil' => $candidatura->estado_civil,
            'Pai' => $candidatura->filiacao_pai,
            'Mãe' => $candidatura->filiacao_mae,
            'BI emitido em' => $candidatura->bi_emitido_em,
            'Data de emissão do BI' => $candidatura->bi_data_emissao?->format('d/m/Y'),
            'Naturalidade — município' => $candidatura->naturalidade_municipio,
            'Naturalidade — província' => $candidatura->naturalidade_provincia,
            'Necessidade especial' => $candidatura->necessidade_especial,
        ],
        'Residência e contactos' => [
            'Município' => $candidatura->residencia_municipio,
            'Bairro' => $candidatura->residencia_bairro,
            'Telefone' => $candidatura->telefone,
            'Telefone alternativo' => $candidatura->telefone2,
            'Email' => $candidatura->email,
        ],
        'Dados académicos e candidatura' => [
            'Curso' => $candidatura->curso,
            'Período' => $candidatura->periodo === 'pos-laboral' ? 'Pós-Laboral' : 'Regular',
            'Habilitações' => $candidatura->habilitacoes,
            'Escola de origem' => $candidatura->escola_origem,
            'Perfil' => $candidatura->perfil,
            'Ano de conclusão' => $candidatura->ano_conclusao,
            'Local de inscrição' => $candidatura->local_inscricao,
            'Observações' => $candidatura->observacoes,
            'Código de exame' => $candidatura->codigo_exame,
            'Pagamento da candidatura confirmado em' => $candidatura->pagamento_confirmado_em?->format('d/m/Y H:i'),
            'Candidatura assinada pelo DAAC em' => $candidatura->assinado_em?->format('d/m/Y H:i'),
            'Código de assinatura da candidatura' => $candidatura->assinatura_codigo,
            'Situação financeira da família' => $candidatura->estado_financeiro,
            'Trabalhador' => $candidatura->trabalhador ? 'Sim' : 'Não',
            'Instituição laboral' => $candidatura->instituicao_laboral,
            'Nota final do exame' => $candidatura->nota_final !== null ? number_format($candidatura->nota_final, 2, ',', '.') : null,
            'Resultado final' => $candidatura->resultado_final === 'admitido' ? 'Admitido' : 'Não admitido',
            'Resultado publicado em' => $candidatura->resultado_publicado_em?->format('d/m/Y H:i'),
        ],
        'Primeira matrícula' => [
            'Pagamento confirmado em' => $candidatura->matricula_pagamento_confirmado_em?->format('d/m/Y H:i'),
            'Pagamento confirmado por' => $candidatura->matricula_pagamento_confirmado_por
                ? \App\Models\User::find($candidatura->matricula_pagamento_confirmado_por)?->name : null,
            'Aprovada pelo DAAC em' => $candidatura->matricula_aprovada_em?->format('d/m/Y H:i'),
            'Ano lectivo' => $candidatura->matricula_ano_lectivo,
            'Rejeitada pelo DAAC em' => $candidatura->matricula_rejeitada_em?->format('d/m/Y H:i'),
            'Motivo da rejeição' => $candidatura->matricula_motivo_rejeicao,
            'Código de aprovação' => $candidatura->matricula_assinatura_codigo,
        ],
    ];
@endphp

@foreach($campos as $secao => $dados)
    <section style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;margin-bottom:16px;">
        <h2 style="font-size:1rem;color:#1e3a5f;margin:0 0 15px;">{{ $secao }}</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;">
            @foreach($dados as $rotulo => $valor)
                <div>
                    <div style="font-size:.75rem;color:#64748b;font-weight:700;">{{ $rotulo }}</div>
                    <div style="font-size:.9rem;color:#1a2332;">{{ $valor ?? '—' }}</div>
                </div>
            @endforeach
        </div>
    </section>
@endforeach
