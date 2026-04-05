<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function create(Request $request)
    {
        $query = Provider::query()->orderBy('name');
        $scope = $request->query('scope');
        if ($scope === 'ai') {
            $query->where('type', Provider::TYPE_AI);
        } elseif ($scope === 'payment') {
            $query->where('type', Provider::TYPE_PAYMENT);
        }
        $providers = $query->get();

        return view('admin.pages.accounts.create', compact('providers', 'scope'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'exists:providers,id'],
            'name' => ['nullable', 'string', 'max:255'],
            'api_key' => ['nullable', 'string'],
            'secret_key' => ['nullable', 'string'],
            'publishable_key' => ['nullable', 'string'],
        ]);

        $provider = Provider::findOrFail($data['provider_id']);

        if ($provider->isStripe()) {
            $plain = array_filter([
                'secret_key' => $data['secret_key'] ?? null,
                'publishable_key' => $data['publishable_key'] ?? null,
            ], fn ($v) => is_string($v) && trim($v) !== '');
            if ($plain === []) {
                return back()->withErrors(['secret_key' => 'Enter Stripe secret key and/or publishable key.'])->withInput();
            }
        } else {
            $plain = array_filter([
                'api_key' => $data['api_key'] ?? null,
            ], fn ($v) => is_string($v) && trim($v) !== '');
            if ($plain === []) {
                return back()->withErrors(['api_key' => 'Enter API key.'])->withInput();
            }
        }

        DB::transaction(function () use ($data, $plain, $request, $provider) {
            $account = Account::create([
                'provider_id' => (int) $data['provider_id'],
                'name' => $data['name'] ?? null,
                'credentials' => Account::encryptCredentialsPayload($plain),
                'status' => $request->boolean('status'),
                'is_default' => $request->boolean('is_default'),
            ]);

            if ($account->is_default) {
                Account::where('provider_id', $account->provider_id)
                    ->where('id', '!=', $account->id)
                    ->update(['is_default' => false]);
            }
        });

        return redirect()
            ->route('admin.integrations.index')
            ->withFragment($provider->isStripe() ? 'payment-keys' : 'ai-keys')
            ->with('success', 'Account created.');
    }

    public function edit(Account $account)
    {
        $providers = Provider::query()->orderBy('name')->get();
        $account->load('provider');

        return view('admin.pages.accounts.edit', compact('account', 'providers'));
    }

    public function update(Request $request, Account $account)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'exists:providers,id'],
            'name' => ['nullable', 'string', 'max:255'],
            'api_key' => ['nullable', 'string'],
            'secret_key' => ['nullable', 'string'],
            'publishable_key' => ['nullable', 'string'],
        ]);

        $provider = Provider::findOrFail($data['provider_id']);

        DB::transaction(function () use ($data, $account, $request, $provider) {
            $existing = is_array($account->credentials) ? $account->credentials : [];
            $merged = $existing;

            if ($provider->isStripe()) {
                foreach (['secret_key', 'publishable_key'] as $key) {
                    $val = $data[$key] ?? null;
                    if (is_string($val) && trim($val) !== '') {
                        $merged[$key] = Crypt::encryptString($val);
                    }
                }
                unset($merged['api_key']);
            } else {
                foreach (['api_key'] as $key) {
                    $val = $data[$key] ?? null;
                    if (is_string($val) && trim($val) !== '') {
                        $merged[$key] = Crypt::encryptString($val);
                    }
                }
                unset($merged['secret_key'], $merged['publishable_key']);
            }

            $account->provider_id = (int) $data['provider_id'];
            $account->name = $data['name'] ?? null;
            $account->credentials = $merged;
            $account->status = $request->boolean('status');
            $account->is_default = $request->boolean('is_default');
            $account->save();

            if ($account->is_default) {
                Account::where('provider_id', $account->provider_id)
                    ->where('id', '!=', $account->id)
                    ->update(['is_default' => false]);
            }
        });

        return redirect()
            ->route('admin.integrations.index')
            ->withFragment($provider->isStripe() ? 'payment-keys' : 'ai-keys')
            ->with('success', 'Account updated.');
    }
}
