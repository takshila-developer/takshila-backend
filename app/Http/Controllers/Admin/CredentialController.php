<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Credential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class CredentialController extends Controller
{
    public function index()
    {
        $credentials = Credential::query()
            ->orderBy('service')
            ->orderByDesc('is_default')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('admin.pages.credentials.index', compact('credentials'));
    }

    public function create()
    {
        $serviceOptions = $this->serviceOptions();
        return view('admin.pages.credentials.create', compact('serviceOptions'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, isUpdate: false);

        $credential = DB::transaction(function () use ($data) {
            $payload = $this->buildCredentialPayload($data, existing: null);

            $credential = Credential::create($payload);

            if (!empty($payload['is_default'])) {
                Credential::where('type', $credential->type)
                    ->where('service', $credential->service)
                    ->where('id', '!=', $credential->id)
                    ->update(['is_default' => false]);
            }

            return $credential;
        });

        return redirect()
            ->route('admin.credentials.edit', $credential)
            ->with('success', 'Credential created successfully.');
    }

    public function edit(Credential $credential)
    {
        $serviceOptions = $this->serviceOptions();
        return view('admin.pages.credentials.edit', compact('credential', 'serviceOptions'));
    }

    public function update(Request $request, Credential $credential)
    {
        $data = $this->validated($request, isUpdate: true);

        DB::transaction(function () use ($data, $credential) {
            $payload = $this->buildCredentialPayload($data, existing: $credential);
            $credential->update($payload);

            if (!empty($payload['is_default'])) {
                Credential::where('type', $credential->type)
                    ->where('service', $credential->service)
                    ->where('id', '!=', $credential->id)
                    ->update(['is_default' => false]);
            }
        });

        return redirect()
            ->route('admin.credentials.edit', $credential)
            ->with('success', 'Credential updated successfully.');
    }

    private function serviceOptions(): array
    {
        return [
            Credential::SERVICE_OPENAI => 'OpenAI',
            Credential::SERVICE_GEMINI => 'Google Gemini',
            Credential::SERVICE_FLUX => 'Flux (BFL)',
            Credential::SERVICE_STRIPE => 'Stripe',
        ];
    }

    private function validated(Request $request, bool $isUpdate): array
    {
        $rules = [
            'type' => ['required', 'string', 'max:50'],
            'service' => ['required', 'string', 'in:' . implode(',', array_keys($this->serviceOptions()))],
            'name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
            'model_name' => ['nullable', 'string', 'max:255'],
        ];

        // Secrets are optional on update (blank means keep).
        $rules['openai_api_key'] = ['nullable', 'string'];
        $rules['gemini_api_key'] = ['nullable', 'string'];
        $rules['flux_api_key'] = ['nullable', 'string'];
        $rules['flux_base_url'] = ['nullable', 'string', 'max:500'];
        $rules['stripe_secret_key'] = ['nullable', 'string'];
        $rules['stripe_publishable_key'] = ['nullable', 'string'];

        $data = $request->validate($rules);

        // Defaults
        $data['name'] = isset($data['name']) ? trim((string) $data['name']) : null;
        $data['model_name'] = isset($data['model_name']) ? trim((string) $data['model_name']) : null;
        $data['type'] = isset($data['type']) ? trim((string) $data['type']) : null;

        if (!$isUpdate && empty($data['name'])) {
            $data['name'] = strtoupper($data['service']);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function buildCredentialPayload(array $data, ?Credential $existing): array
    {
        $service = (string) $data['service'];

        $payload = [
            'type' => $data['type'] ?? null,
            'service' => $service,
            'name' => $data['name'] ?? null,
            'status' => (bool) $data['status'],
            'is_default' => (bool) ($data['is_default'] ?? false),
        ];

        $existingValue = ($existing && is_array($existing->value)) ? $existing->value : [];
        $value = $existingValue;

        if ($service === Credential::SERVICE_OPENAI) {
            $apiKey = trim((string) ($data['openai_api_key'] ?? ''));
            if ($apiKey !== '') {
                $value['api_key'] = Crypt::encryptString($apiKey);
                $payload['key_hash'] = hash('sha256', $service . ':' . $apiKey);
            }

            $modelName = trim((string) ($data['model_name'] ?? ''));
            if ($modelName !== '') {
                $value['model_name'] = $modelName;
            }
        }

        if ($service === Credential::SERVICE_GEMINI) {
            $apiKey = trim((string) ($data['gemini_api_key'] ?? ''));
            if ($apiKey !== '') {
                $value['api_key'] = Crypt::encryptString($apiKey);
                $payload['key_hash'] = hash('sha256', $service . ':' . $apiKey);
            }

            $modelName = trim((string) ($data['model_name'] ?? ''));
            if ($modelName !== '') {
                $value['model_name'] = $modelName;
            }
        }

        if ($service === Credential::SERVICE_FLUX) {
            $apiKey = trim((string) ($data['flux_api_key'] ?? ''));
            if ($apiKey !== '') {
                $value['api_key'] = Crypt::encryptString($apiKey);
                $payload['key_hash'] = hash('sha256', $service . ':' . $apiKey);
            }

            $modelName = trim((string) ($data['model_name'] ?? ''));
            if ($modelName !== '') {
                $value['model_name'] = $modelName;
            }

            $baseUrl = trim((string) ($data['flux_base_url'] ?? ''));
            if ($baseUrl !== '') {
                $value['base_url'] = rtrim($baseUrl, '/');
            }
        }

        if ($service === Credential::SERVICE_STRIPE) {
            $secret = trim((string) ($data['stripe_secret_key'] ?? ''));
            $publishable = trim((string) ($data['stripe_publishable_key'] ?? ''));

            if ($secret !== '') {
                $value['secret_key'] = Crypt::encryptString($secret);
                $payload['key_hash'] = hash('sha256', $service . ':' . $secret);
            }
            if ($publishable !== '') {
                $value['publishable_key'] = Crypt::encryptString($publishable);
            }
        }

        if (!empty($value)) {
            $payload['value'] = $value;
        }

        // If user didn't submit a new secret, keep existing key_hash.
        if (!array_key_exists('key_hash', $payload) && $existing) {
            $payload['key_hash'] = $existing->key_hash;
        }

        return $payload;
    }
}
