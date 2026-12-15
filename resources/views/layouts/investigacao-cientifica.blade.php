<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Departamento de Investigação Científica') — ISP-Bié</title>
    @php
        $manifestPath = public_path('build/manifest.json');
        $manifest = file_exists($manifestPath) ? (json_decode(file_get_contents($manifestPath), true) ?? []) : [];
        $cssFile = $manifest['resources/css/app.css']['file'] ?? null;
    @endphp
    @if($cssFile)<link rel="stylesheet" href="{{ asset('build/'.$cssFile) }}">@endif
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f8fafc; color: #1a202c; font-family: 'Segoe UI', Arial, sans-serif; }
        .painel-nav { position: fixed; inset: 0 auto 0 0; width: 250px; display: flex; flex-direction: column; background: #1e3a5f; color: #fff; box-shadow: 2px 0 16px rgba(15,31,61,.12); }
        .painel-marca { display: flex; align-items: center; gap: 12px; padding: 24px 18px; border-bottom: 1px solid rgba(255,255,255,.18); text-decoration: none; color: #fff; }
        .painel-marca img { width: 38px; height: 38px; object-fit: contain; }
        .painel-marca strong { font-size: .89rem; line-height: 1.3; }
        .painel-links { flex: 1; padding: 18px 10px; }
        .painel-links a { display: block; color: #fff; text-decoration: none; padding: 12px 14px; border-radius: 9px; margin-bottom: 5px; font-weight: 600; font-size: .94rem; }
        .painel-links a:hover, .painel-links a.active { background: #0f1f3d; }
        .painel-sair { padding: 14px; border-top: 1px solid rgba(255,255,255,.18); }
        .painel-sair button { width: 100%; padding: 10px; border: 0; border-radius: 8px; background: #fff; color: #1e3a5f; font-weight: 700; cursor: pointer; }
        .painel-topo { margin-left: 250px; background: #fff; border-bottom: 3px solid #F05A28; padding: 19px 32px; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        .painel-topo h1 { margin: 0; font-size: 1.12rem; color: #1e3a5f; }
        .painel-topo span { font-size: .86rem; color: #64748b; }
        .painel-conteudo { margin-left: 250px; padding: 0 20px 28px; min-height: calc(100vh - 70px); }
        .painel-conteudo input, .painel-conteudo select, .painel-conteudo textarea, .painel-conteudo button { font-family: inherit; }
        @media (max-width: 800px) {
            .painel-nav { position: relative; width: 100%; }
            .painel-marca { padding: 12px 16px; }
            .painel-links { padding: 8px 10px; display: flex; gap: 4px; overflow-x: auto; }
            .painel-links a { white-space: nowrap; margin: 0; }
            .painel-sair { padding: 8px 12px; }
            .painel-topo, .painel-conteudo { margin-left: 0; }
            .painel-topo { padding: 14px 18px; }
            .painel-conteudo { padding: 0 8px 24px; }
        }
    </style>
</head>
<body>
    <aside class="painel-nav" aria-label="Navegação do Departamento de Investigação Científica">
        <a class="painel-marca" href="{{ route('investigacao.dashboard') }}">
            <img src="{{ asset('images/logo.png') }}" alt="ISP-Bié">
            <strong>Departamento de<br>Investigação Científica</strong>
        </a>
        <nav class="painel-links">
            <a class="{{ request()->routeIs('investigacao.dashboard') ? 'active' : '' }}" href="{{ route('investigacao.dashboard') }}">Visão Geral</a>
            <a class="{{ request()->routeIs('investigacao.concursos.*') && ! request()->routeIs('investigacao.concursos.alerts*') ? 'active' : '' }}" href="{{ route('investigacao.concursos.index') }}">Concursos Públicos</a>
            <a class="{{ request()->routeIs('investigacao.concursos.alerts*') ? 'active' : '' }}" href="{{ route('investigacao.concursos.alerts') }}">Alertas e Assinantes</a>
            <a class="{{ request()->routeIs('investigacao.projects.*') ? 'active' : '' }}" href="{{ route('investigacao.projects.index') }}">Projectos de Investigação</a>
            <a class="{{ request()->routeIs('investigacao.revistas*') ? 'active' : '' }}" href="{{ route('investigacao.revistas') }}">Artigos e Revista</a>
            <a href="{{ route('trabalhe-conosco') }}" target="_blank" rel="noopener noreferrer">Página Pública ↗</a>
        </nav>
        <form class="painel-sair" method="POST" action="{{ route('investigacao.logout') }}">@csrf<button type="submit">Sair</button></form>
    </aside>
    <header class="painel-topo"><h1>Departamento de Investigação Científica</h1><span>{{ auth()->user()->name }}</span></header>
    <main class="painel-conteudo">@yield('content')</main>
    @stack('scripts')
</body>
</html>
