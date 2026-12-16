<p>Olá, {{ $inscricao->nome }}.</p>

<p>O Departamento de Investigação Científica solicita a substituição dos seguintes documentos da sua inscrição no concurso <strong>{{ $inscricao->concurso->title }}</strong>:</p>

<ul>
    @foreach($nomesDocumentos as $nomeDocumento)
        <li>{{ $nomeDocumento }}</li>
    @endforeach
</ul>

@if($motivo)
    <p><strong>Observação do departamento:</strong> {{ $motivo }}</p>
@endif

<p><a href="{{ $url }}">Enviar os documentos corrigidos</a></p>
<p>Este link é pessoal e expira em 14 dias. Depois do envio, deixa de funcionar. Não partilhe o link.</p>

<p>ISP-Bié</p>
