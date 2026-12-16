<?php

namespace App\Http\Controllers\InvestigacaoCientifica;

use App\Http\Controllers\Controller;
use App\Models\Concurso;
use App\Models\ConcursoAlert;
use App\Models\ConcursoAttachment;
use App\Support\ConcursoDocumentos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use App\Mail\ConcursoPublished;

class ConcursoController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Concurso::class);
        $query = Concurso::withCount('inscricoes')->orderByDesc('publish_at');
        if (in_array($request->query('carreira'), ['Docente', 'Investigação Científica'], true)) {
            $query->where('area', $request->query('carreira'));
        }
        $concursos = $query->paginate(20)->withQueryString();
        return view('investigacao-cientifica.concursos.index', compact('concursos'));
    }

    public function create()
    {
        Gate::authorize('create', Concurso::class);
        return view('investigacao-cientifica.concursos.create');
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Concurso::class);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:500',
            'body' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'publish_at' => 'nullable|date',
            'aceita_inscricoes' => 'sometimes|boolean',
            'inscricoes_ate' => 'nullable|date',
            'area' => 'required|in:Docente,Investigação Científica',
            'documentos_exigidos' => 'nullable|string|max:2000',
            'attachments.*' => 'file|mimes:pdf,doc,docx|max:10240',
        ]);

        $data['aceita_inscricoes'] = $request->boolean('aceita_inscricoes');
        $data['perfil_documental'] = ConcursoDocumentos::perfilDaCarreira($data['area']);
        $data['documentos_exigidos'] = $this->documentosExigidos($data);

        $concurso = Concurso::create($data + ['created_by' => auth()->id()]);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                // store on the public disk so files are served from /storage
                $path = $file->store('concursos', 'public');
                $concurso->attachments()->create([
                    'path' => $path,
                    'original_name' => basename($file->getClientOriginalName()),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }

        // If published on create, notify
        if ($concurso->status === 'published') {
            try {
                // queue email to avoid blocking request; requires a queue worker (QUEUE_CONNECTION not 'sync')
                Mail::to(['dpto.rhas@isp-bie.ao','geral@isp-bie.ao'])->queue(new ConcursoPublished($concurso));
                // also notify subscribed users who gave consent, in batches to avoid memory issues
                $this->queueConcursoAlertsToSubscribers($concurso);
            } catch (\Throwable $e) {
                // fallback to synchronous send if queueing fails
                try {
                    Mail::to(['dpto.rhas@isp-bie.ao','geral@isp-bie.ao'])->send(new ConcursoPublished($concurso));
                    $this->sendConcursoAlertsToSubscribersSync($concurso);
                } catch (\Throwable $e2) {
                    \Log::error('Falha ao enviar email de concurso publicado: '.$e2->getMessage());
                }
            }
        }

        return redirect()->route('investigacao.concursos.index')->with('status', 'Concurso criado.');
    }

    public function edit(Concurso $concurso)
    {
        Gate::authorize('update', $concurso);
        return view('investigacao-cientifica.concursos.edit', compact('concurso'));
    }

    /**
     * Show a single concurso. Redirect to edit to avoid missing view errors.
     */
    public function show(Concurso $concurso)
    {
        return redirect()->route('investigacao.concursos.edit', $concurso);
    }

    public function update(Request $request, Concurso $concurso)
    {
        Gate::authorize('update', $concurso);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:500',
            'body' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'publish_at' => 'nullable|date',
            'aceita_inscricoes' => 'sometimes|boolean',
            'inscricoes_ate' => 'nullable|date',
            'area' => 'required|in:Docente,Investigação Científica',
            'documentos_exigidos' => 'nullable|string|max:2000',
            'attachments.*' => 'file|mimes:pdf,doc,docx|max:10240',
        ]);

        $data['aceita_inscricoes'] = $request->boolean('aceita_inscricoes');
        $data['perfil_documental'] = ConcursoDocumentos::perfilDaCarreira($data['area']);
        $data['documentos_exigidos'] = $this->documentosExigidos($data);

        $was = $concurso->status;
        $concurso->update($data);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('concursos', 'public');
                $concurso->attachments()->create([
                    'path' => $path,
                    'original_name' => basename($file->getClientOriginalName()),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }

        // If changed to published, notify
        if ($concurso->status === 'published' && $was !== 'published') {
            try {
                Mail::to(['dpto.rhas@isp-bie.ao','geral@isp-bie.ao'])->queue(new ConcursoPublished($concurso));
                $this->queueConcursoAlertsToSubscribers($concurso);
            } catch (\Throwable $e) {
                try {
                    Mail::to(['dpto.rhas@isp-bie.ao','geral@isp-bie.ao'])->send(new ConcursoPublished($concurso));
                    $this->sendConcursoAlertsToSubscribersSync($concurso);
                } catch (\Throwable $e2) {
                    \Log::error('Falha ao enviar email de concurso publicado: '.$e2->getMessage());
                }
            }
        }

        return redirect()->route('investigacao.concursos.index')->with('status', 'Concurso atualizado.');
    }

    private function documentosExigidos(array $data): array
    {
        $texto = trim((string) ($data['documentos_exigidos'] ?? ''));
        $nomes = $texto === ''
            ? ConcursoDocumentos::sugestoes($data['perfil_documental'])
            : ConcursoDocumentos::normalizar($texto);

        if (count($nomes) > 12 || collect($nomes)->contains(fn ($nome) => mb_strlen($nome) > 120)) {
            throw ValidationException::withMessages([
                'documentos_exigidos' => 'Indique no máximo 12 documentos, com até 120 caracteres por linha.',
            ]);
        }

        return $nomes;
    }

    /**
     * Endereços de subscritores de alertas de concurso, prontos para uso em
     * cabeçalhos de email: únicos, sem os endereços internos indicados em
     * $exclude e revalidados por MailAddressSanitizer — defesa em
     * profundidade contra CVE-2026-48019 (bypass da validação 'email' do
     * Laravel <12.60/<13.10 que este site ainda não pode adoptar).
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    protected function subscriberEmails(bool $onlyConsented, array $exclude = ['dpto.rhas@isp-bie.ao', 'geral@isp-bie.ao'])
    {
        $query = \App\Models\ConcursoAlert::whereNotNull('email');
        if ($onlyConsented) {
            $query->where('consent', true);
        }

        return $query->pluck('email')
            ->map(fn ($e) => \App\Support\MailAddressSanitizer::clean($e))
            ->filter()
            ->unique()
            ->reject(fn ($e) => in_array($e, $exclude))
            ->values();
    }

    protected function queueConcursoAlertsToSubscribers(\App\Models\Concurso $concurso)
    {
        try {
            $emails = $this->subscriberEmails(onlyConsented: true);

            $chunkSize = 100; // adjust based on queue/provider limits
            $emails->chunk($chunkSize)->each(function ($chunk) use ($concurso) {
                try {
                    Mail::to($chunk->toArray())->queue(new ConcursoPublished($concurso));
                } catch (\Throwable $e) {
                    \Log::error('Falha ao enfileirar alertas para concuso subscribers: '.$e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Erro ao preparar lista de assinantes para alerts: '.$e->getMessage());
        }
    }

    /**
     * Synchronous fallback to send alerts to subscribers (used when queue unavailable).
     */
    protected function sendConcursoAlertsToSubscribersSync(\App\Models\Concurso $concurso)
    {
        try {
            $emails = $this->subscriberEmails(onlyConsented: true);

            $chunkSize = 100;
            $emails->chunk($chunkSize)->each(function ($chunk) use ($concurso) {
                try {
                    Mail::to($chunk->toArray())->send(new ConcursoPublished($concurso));
                } catch (\Throwable $e) {
                    \Log::error('Falha ao enviar alertas sincronamente: '.$e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Erro no envio sincronico de alerts: '.$e->getMessage());
        }
        }

    public function destroy(Concurso $concurso)
    {
        Gate::authorize('delete', $concurso);

        if ($concurso->inscricoes()->exists()) {
            return back()->with('status', 'Este concurso contém inscrições e não pode ser removido. Pode desativar novas inscrições ou colocá-lo em rascunho.');
        }
        // delete attached files
        foreach ($concurso->attachments as $att) {
            try {
                // attachments may be stored with a 'public/' prefix from older code,
                // normalize and delete from the public disk
                // use # delimiters to avoid needing escaped slashes in the pattern
                $p = preg_replace('#^public/#', '', $att->path);
                Storage::disk('public')->delete($p);
            } catch (\Throwable $e) { }
        }
        $concurso->delete();
        return redirect()->route('investigacao.concursos.index')->with('status', 'Concurso removido.');
    }

    public function destroyAttachment($id)
    {
        $att = ConcursoAttachment::findOrFail($id);
        try {
            // normalize any legacy 'public/' prefix
            $p = preg_replace('#^public/#', '', $att->path);
            Storage::disk('public')->delete($p);
        } catch (\Throwable $e) { }
        $att->delete();
        return back()->with('status', 'Anexo removido.');
    }

    /**
     * Manually trigger resending alerts for a specific concurso.
     */
    public function resendAlerts(Concurso $concurso)
    {
        try {
            $this->queueConcursoAlertsToSubscribers($concurso);
            return back()->with('status', 'Envio de alertas enfileirado para este concurso.');
        } catch (\Throwable $e) {
            \Log::error('Falha ao reenviar alertas para concurso '.$concurso->id.': '.$e->getMessage());
            return back()->withErrors('Falha ao enfileirar envio de alertas. Verifique os logs.');
        }
    }

    /**
     * Manually trigger resending alerts to ALL subscribers (ignores consent and area).
     */
    public function resendAlertsAll(Concurso $concurso)
    {
        try {
            $emails = $this->subscriberEmails(onlyConsented: false);

            $chunkSize = 100;
            $emails->chunk($chunkSize)->each(function ($chunk) use ($concurso) {
                try {
                    Mail::to($chunk->toArray())->queue(new ConcursoPublished($concurso));
                } catch (\Throwable $e) {
                    \Log::error('Falha ao enfileirar alertas (ALL) para concurso: '.$e->getMessage());
                }
            });

            return back()->with('status', 'Envio de alertas enfileirado para TODOS os assinantes.');
        } catch (\Throwable $e) {
            \Log::error('Falha ao reenviar alertas (ALL) para concurso '.$concurso->id.': '.$e->getMessage());
            // fallback: try synchronous send
            try {
                $emails = $this->subscriberEmails(onlyConsented: false);
                $emails->chunk(100)->each(function ($chunk) use ($concurso) {
                    try { Mail::to($chunk->toArray())->send(new ConcursoPublished($concurso)); } catch (\Throwable $e) { \Log::error('Falha no envio sincronico (ALL): '.$e->getMessage()); }
                });
                return back()->with('status', 'Envio sincronico concluído para TODOS os assinantes (fallback).');
            } catch (\Throwable $e2) {
                \Log::error('Falha no fallback de envio (ALL): '.$e2->getMessage());
                return back()->withErrors('Falha ao enfileirar/envio de alertas a todos. Verifique os logs.');
            }
        }
    }

    /**
     * Admin: list subscriptions to concurso alerts
     */
    public function alerts(Request $request)
    {
        // By default show only subscribers who gave consent. Pass ?all=1 to show everyone.
        $query = ConcursoAlert::query();

        if (! $request->boolean('all')) {
            $query->where('consent', true);
        }

        $alerts = $query->orderByDesc('created_at')->paginate(25)->appends($request->only('all'));
        return view('investigacao-cientifica.concursos.alerts', compact('alerts'));
    }

    /**
     * Export alerts as CSV. Respects the same `all` query param (default: only consent=true).
     */
    public function alertsExport(Request $request)
    {
        $query = ConcursoAlert::query();
        if (! $request->boolean('all')) {
            $query->where('consent', true);
        }

        $alerts = $query->orderByDesc('created_at')->get();

        $filename = 'concurso_alerts_'.now()->format('Ymd_His').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($alerts) {
            $out = fopen('php://output', 'w');
            // BOM for UTF-8 in some spreadsheet apps
            fprintf($out, "%s", chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['id','name','email','phone','interests','consent','created_at']);
            foreach ($alerts as $a) {
                $interests = is_array($a->interests) ? implode('; ', $a->interests) : ($a->interests ?? '');
                fputcsv($out, [
                    $a->id,
                    $this->csvSanitize($a->name),
                    $this->csvSanitize($a->email),
                    $this->csvSanitize($a->phone),
                    $this->csvSanitize($interests),
                    $a->consent ? 'Sim' : 'Nao',
                    $a->created_at ? $a->created_at->toDateTimeString() : '',
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * List subscribers that match a specific concurso's area.
     */
    public function subscribers(Request $request, Concurso $concurso)
    {
        $query = ConcursoAlert::query();

        if (! $request->boolean('all')) {
            $query->where('consent', true);
        }

        // If concurso has an area, prefer explicit JSON contains match
        if ($concurso->area) {
            $query->whereJsonContains('interests', $concurso->area);
        }

        if ($q = $request->input('q')) {
            $query->where(function ($q2) use ($q) {
                $q2->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            });
        }

        $subscribers = $query->orderByDesc('created_at')->paginate(25)->withQueryString();
        return view('investigacao-cientifica.concursos.subscribers', compact('subscribers', 'concurso'));
    }

    /**
     * Export subscribers for a specific concurso.
     */
    public function subscribersExport(Request $request, Concurso $concurso)
    {
        $query = ConcursoAlert::query();
        if (! $request->boolean('all')) {
            $query->where('consent', true);
        }
        if ($concurso->area) {
            $query->whereJsonContains('interests', $concurso->area);
        }
        if ($q = $request->input('q')) {
            $query->where(function ($q2) use ($q) {
                $q2->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            });
        }

        $alerts = $query->orderByDesc('created_at')->get();

        $filename = 'concurso_'.$concurso->id.'_subscribers_'.now()->format('Ymd_His').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($alerts) {
            $out = fopen('php://output', 'w');
            fprintf($out, "%s", chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['id','name','email','phone','interests','consent','created_at']);
            foreach ($alerts as $a) {
                $interests = is_array($a->interests) ? implode('; ', $a->interests) : ($a->interests ?? '');
                fputcsv($out, [
                    $a->id,
                    $this->csvSanitize($a->name),
                    $this->csvSanitize($a->email),
                    $this->csvSanitize($a->phone),
                    $this->csvSanitize($interests),
                    $a->consent ? 'Sim' : 'Nao',
                    $a->created_at ? $a->created_at->toDateTimeString() : '',
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Prevent CSV formula injection by prefixing dangerous leading characters.
     * Protects against spreadsheet apps interpreting user data as formulas.
     */
    private function csvSanitize(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
