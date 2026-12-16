<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Substituir documentos — ISP-Bié</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #f1f5f9; color: #1a202c; font-family: Arial, sans-serif; padding: 24px; }
        main { max-width: 620px; margin: 48px auto; background: #fff; border-radius: 14px; padding: 28px; border-top: 4px solid #F05A28; box-shadow: 0 8px 28px rgba(0,0,0,.08); }
        h1 { color: #1e3a5f; margin: 0 0 12px; font-size: 1.6rem; }
        p { line-height: 1.5; }
        label { display: block; font-weight: 700; margin: 20px 0 6px; }
        input[type=file] { display: block; width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; }
        button { border: 0; background: #1e3a5f; color: white; font-weight: 700; padding: 12px 20px; border-radius: 8px; cursor: pointer; margin-top: 22px; }
        .erro { background: #fef2f2; color: #991b1b; padding: 12px; border-radius: 8px; }
    </style>
</head>
<body>
<main>
    <h1>Substituir documentos</h1>
    <p>Inscrição de {{ $inscricao->nome }} no concurso <strong>{{ $inscricao->concurso->title }}</strong>.</p>
    @if($inscricao->substituicao_motivo)<p><strong>Observação do departamento:</strong> {{ $inscricao->substituicao_motivo }}</p>@endif
    <p>Envie apenas os documentos indicados abaixo. Cada PDF deve estar legível e ter no máximo 10 MB e 100 páginas. Este link expira em {{ $inscricao->substituicao_expira_em->format('d/m/Y') }} e funciona uma vez.</p>
    @if($errors->any())
        <div class="erro" role="alert"><strong>Corrija os anexos:</strong><ul>@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ route('concursos.inscricoes.substituir.store', [$inscricao, $token]) }}" enctype="multipart/form-data">
        @csrf
        @foreach($documentos as $indice => $nome)
            <label for="documento-{{ $indice }}">{{ $nome }} *</label>
            <input id="documento-{{ $indice }}" name="documentos[{{ $indice }}]" type="file" accept=".pdf,application/pdf" required>
        @endforeach
        <button type="submit">Enviar documentos corrigidos</button>
    </form>
</main>
</body>
</html>
