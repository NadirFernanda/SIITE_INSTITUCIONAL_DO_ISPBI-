<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdmissionCycleController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'regex:/^\d{4}\/\d{4}$/', 'unique:admission_cycles,code'],
        ]);
        $this->validateYears($data['code']);

        AdmissionCycle::create(['code' => $data['code']]);

        return back()->with('success', 'Edição criada. Active-a quando estiver pronta para receber candidaturas.');
    }

    public function identifyLegacy(Request $request, AdmissionCycle $cycle)
    {
        abort_unless($cycle->code === 'LEGADO', 409);
        $data = $request->validate([
            'code' => ['required', 'regex:/^\d{4}\/\d{4}$/', 'unique:admission_cycles,code'],
        ]);
        $this->validateYears($data['code']);
        $cycle->update(['code' => $data['code']]);

        return redirect()->route('admin.resultados.index', ['cycle' => $cycle->id])
            ->with('success', "Edição anterior identificada como {$cycle->code}.");
    }

    public function activate(AdmissionCycle $cycle)
    {
        DB::transaction(function () use ($cycle) {
            AdmissionCycle::where('active_key', 1)->lockForUpdate()->update(['active_key' => null]);
            $cycle->update(['active_key' => 1]);
        });

        return redirect()->route('admin.resultados.index', ['cycle' => $cycle->id])
            ->with('success', "Edição {$cycle->code} activada para novas candidaturas.");
    }

    private function validateYears(string $code): void
    {
        [$start, $end] = array_map('intval', explode('/', $code));
        if ($end !== $start + 1) {
            throw ValidationException::withMessages(['code' => 'A edição deve conter anos consecutivos, por exemplo 2026/2027.']);
        }
    }
}
