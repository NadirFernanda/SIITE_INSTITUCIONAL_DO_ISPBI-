@extends('layouts.investigacao-cientifica')

@section('content')
<div style="max-width:1100px;margin:0 auto;padding:34px 20px;">
    <h2 style="font-size:1.7rem;color:#1e3a5f;margin:0 0 6px;">Visão Geral</h2>
    <p style="color:#64748b;margin:0 0 28px;">Acompanhe concursos, investigação e publicações científicas do ISP-Bié.</p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:28px;">
        <a href="{{ route('investigacao.concursos.index') }}" style="background:#fff;border:1px solid #e2e8f0;border-top:3px solid #F05A28;border-radius:12px;padding:22px;text-decoration:none;color:#1e3a5f;box-shadow:0 1px 6px rgba(0,0,0,.05);"><strong style="display:block;font-size:2rem;">{{ $concursos }}</strong><span>Concursos públicos</span></a>
        <a href="{{ route('investigacao.concursos.index') }}" style="background:#fff;border:1px solid #e2e8f0;border-top:3px solid #F05A28;border-radius:12px;padding:22px;text-decoration:none;color:#1e3a5f;box-shadow:0 1px 6px rgba(0,0,0,.05);"><strong style="display:block;font-size:2rem;">{{ $inscricoes }}</strong><span>Inscrições em concursos</span></a>
        <a href="{{ route('investigacao.concursos.index') }}" style="background:#fff;border:1px solid #e2e8f0;border-top:3px solid #F05A28;border-radius:12px;padding:22px;text-decoration:none;color:#1e3a5f;box-shadow:0 1px 6px rgba(0,0,0,.05);"><strong style="display:block;font-size:2rem;">{{ $revisaoDocumental }}</strong><span>Inscrições para revisão documental</span></a>
        <a href="{{ route('investigacao.projects.index') }}" style="background:#fff;border:1px solid #e2e8f0;border-top:3px solid #F05A28;border-radius:12px;padding:22px;text-decoration:none;color:#1e3a5f;box-shadow:0 1px 6px rgba(0,0,0,.05);"><strong style="display:block;font-size:2rem;">{{ $projectos }}</strong><span>Projectos de investigação</span></a>
        <a href="{{ route('investigacao.revistas') }}" style="background:#fff;border:1px solid #e2e8f0;border-top:3px solid #F05A28;border-radius:12px;padding:22px;text-decoration:none;color:#1e3a5f;box-shadow:0 1px 6px rgba(0,0,0,.05);"><strong style="display:block;font-size:2rem;">{{ $artigosPendentes }}</strong><span>Artigos por analisar</span></a>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
        <a href="{{ route('investigacao.projects.index') }}" style="display:block;background:#eaeff5;color:#1e3a5f;border-radius:10px;padding:20px;text-decoration:none;font-weight:700;">Gerir projectos de investigação →</a>
        <a href="{{ route('investigacao.revistas') }}" style="display:block;background:#eaeff5;color:#1e3a5f;border-radius:10px;padding:20px;text-decoration:none;font-weight:700;">Analisar artigos da revista →</a>
        <a href="{{ route('investigacao.concursos.index') }}" style="display:block;background:#eaeff5;color:#1e3a5f;border-radius:10px;padding:20px;text-decoration:none;font-weight:700;">Gerir concursos públicos →</a>
    </div>
</div>
@endsection
