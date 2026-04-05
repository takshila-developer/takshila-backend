<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Merchant;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MerchantController extends Controller
{
    public function create()
    {
        $providers = Provider::query()->where('type', Provider::TYPE_PAYMENT)->orderBy('name')->get();
        $accounts = Account::query()
            ->whereHas('provider', fn ($q) => $q->where('type', Provider::TYPE_PAYMENT))
            ->with('provider')
            ->orderBy('provider_id')
            ->get();

        return view('admin.pages.merchants.create', compact('providers', 'accounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'exists:providers,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'name' => ['required', 'string', 'max:255'],
            'config_json' => ['nullable', 'string'],
        ]);

        $config = null;
        $raw = trim((string) ($data['config_json'] ?? ''));
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return back()->withErrors(['config_json' => 'Invalid JSON'])->withInput();
            }
            $config = $decoded;
        }

        Merchant::create([
            'provider_id' => (int) $data['provider_id'],
            'account_id' => (int) $data['account_id'],
            'name' => $data['name'],
            'config' => $config,
            'status' => $request->boolean('status'),
        ]);

        return redirect()
            ->route('admin.integrations.index')
            ->withFragment('merchants')
            ->with('success', 'Merchant created.');
    }

    public function edit(Merchant $merchant)
    {
        $providers = Provider::query()->where('type', Provider::TYPE_PAYMENT)->orderBy('name')->get();
        $accounts = Account::query()
            ->whereHas('provider', fn ($q) => $q->where('type', Provider::TYPE_PAYMENT))
            ->with('provider')
            ->orderBy('provider_id')
            ->get();
        $merchant->load(['provider', 'account']);

        return view('admin.pages.merchants.edit', compact('merchant', 'providers', 'accounts'));
    }

    public function update(Request $request, Merchant $merchant)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'exists:providers,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'name' => ['required', 'string', 'max:255'],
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

        DB::transaction(function () use ($data, $config, $merchant, $request) {
            $merchant->update([
                'provider_id' => (int) $data['provider_id'],
                'account_id' => (int) $data['account_id'],
                'name' => $data['name'],
                'config' => $config,
                'status' => $request->boolean('status'),
            ]);
        });

        return redirect()
            ->route('admin.integrations.index')
            ->withFragment('merchants')
            ->with('success', 'Merchant updated.');
    }
}
