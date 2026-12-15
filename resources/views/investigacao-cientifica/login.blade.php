<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar — Departamento de Investigação Científica — ISP-Bié</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; background: linear-gradient(145deg,#0f1f3d,#1e3a5f); font-family: 'Segoe UI',Arial,sans-serif; color: #1a202c; display: grid; place-items: center; padding: 24px; }
        .cartao { width: min(100%, 440px); background: #fff; border-radius: 16px; padding: 36px; box-shadow: 0 24px 60px rgba(0,0,0,.22); border-top: 4px solid #F05A28; }
        .marca { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
        .marca img { width: 54px; height: 54px; object-fit: contain; }
        h1 { color: #1e3a5f; font-size: 1.45rem; line-height: 1.2; margin: 0; }
        p { color: #64748b; font-size: .92rem; line-height: 1.5; }
        label { display: block; margin: 18px 0 6px; font-size: .88rem; font-weight: 700; color: #374151; }
        input { display: block; width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 12px 13px; font-size: 1rem; }
        input:focus { outline: 2px solid #a8c4e0; border-color: #1e3a5f; }
        button { width: 100%; border: 0; border-radius: 8px; background: #1e3a5f; color: #fff; font-size: 1rem; font-weight: 700; padding: 13px; margin-top: 24px; cursor: pointer; }
        button:hover { background: #0f1f3d; }
        .erro { border: 1px solid #fecaca; background: #fff5f5; color: #b91c1c; border-radius: 8px; padding: 12px; font-size: .88rem; }
        .rodape { margin-top: 20px; text-align: center; font-size: .86rem; }
        .rodape a { color: #1e3a5f; font-weight: 600; }
    </style>
</head>
<body>
    <main class="cartao">
        <div class="marca"><img src="{{ asset('images/logo.png') }}" alt="ISP-Bié"><h1>Departamento de Investigação Científica</h1></div>
        <p>Acesso à gestão de concursos, projectos e publicações científicas do ISP-Bié.</p>
        @if($errors->any())<div class="erro" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('investigacao.login.store') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            <label for="password">Palavra-passe</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="submit">Entrar no painel</button>
        </form>
        <div class="rodape"><a href="{{ route('password.request') }}">Esqueceu a palavra-passe?</a> · <a href="{{ route('welcome') }}">Voltar ao site</a></div>
    </main>
</body>
</html>
