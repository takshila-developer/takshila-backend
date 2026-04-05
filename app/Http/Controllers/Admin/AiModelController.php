<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiModelController extends Controller
{
    public function create()
    {
        $providers = Provider::query()->where('type', Provider::TYPE_AI)->orderBy('name')->get();
        $accounts = \App\Models\Account::query()
            ->whereHas('provider', fn ($q) => $q->where('type', Provider::TYPE_AI))
            ->with('provider')
            ->orderBy('provider_id')
            ->get();

        return view('admin.pages.ai_models.create', compact('providers', 'accounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'exists:providers,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:text,image,video'],
            'config_json' => ['nullable', 'string'],
        ]);

        $config = [];
        $rawConfig = trim((string) ($data['config_json'] ?? ''));
        if ($rawConfig !== '') {
            $decoded = json_decode($rawConfig, true);
            if (!is_array($decoded)) {
                return back()->withErrors(['config_json' => 'Invalid JSON'])->withInput();
            }
            $config = $decoded;
        }

        DB::transaction(function () use ($data, $config, $request) {
            $m = AiModel::create([
                'provider_id' => (int) $data['provider_id'],
                'account_id' => !empty($data['account_id']) ? (int) $data['account_id'] : null,
                'name' => $data['name'],
                'type' => $data['type'],
                'config' => $config ?: null,
                'status' => $request->boolean('status'),
                'is_default' => $request->boolean('is_default'),
            ]);

            if ($m->is_default) {
                AiModel::where('provider_id', $m->provider_id)
                    ->where('type', $m->type)
                    ->where('id', '!=', $m->id)
                    ->update(['is_default' => false]);
            }
        });

        return redirect()
            ->route('admin.integrations.index')
            ->withFragment('ai-models')
            ->with('success', 'AI model created.');
    }

    public function edit(AiModel $aiModel)
    {
        $providers = Provider::query()->where('type', Provider::TYPE_AI)->orderBy('name')->get();
        $accounts = \App\Models\Account::query()
            ->whereHas('provider', fn ($q) => $q->where('type', Provider::TYPE_AI))
            ->with('provider')
            ->orderBy('provider_id')
            ->get();
        $aiModel->load(['provider', 'account']);

        return view('admin.pages.ai_models.edit', compact('aiModel', 'providers', 'accounts'));
    }

    public function update(Request $request, AiModel $aiModel)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'exists:providers,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:text,image,video'],
            'config_json' => ['nullable', 'string'],
        ]);

        $raw = trim((string) ($data['config_json'] ?? ''));
        if ($raw === '') {
            $config = null;
        } else {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return back()->withErrors(['config_json' => 'Invalid JSON'])->withInput();
            }
            $config = $decoded;
        }

        DB::transaction(function () use ($data, $config, $aiModel, $request) {
            $aiModel->update([
                'provider_id' => (int) $data['provider_id'],
                'account_id' => !empty($data['account_id']) ? (int) $data['account_id'] : null,
                'name' => $data['name'],
                'type' => $data['type'],
                'config' => $config,
                'status' => $request->boolean('status'),
                'is_default' => $request->boolean('is_default'),
            ]);

            if ($aiModel->is_default) {
                AiModel::where('provider_id', $aiModel->provider_id)
                    ->where('type', $aiModel->type)
                    ->where('id', '!=', $aiModel->id)
                    ->update(['is_default' => false]);
            }
        });

        return redirect()
            ->route('admin.integrations.index')
            ->withFragment('ai-models')
            ->with('success', 'AI model updated.');
    }
}
