<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Credential;
use Illuminate\Http\Request;

class CredentialController extends Controller
{
    private const KNOWN_SERVICES = [
        Credential::SERVICE_OPENAI => 'OpenAI API Key',
        Credential::SERVICE_STRIPE_SECRET => 'Stripe Secret Key',
        Credential::SERVICE_STRIPE_PUBLISHABLE => 'Stripe Publishable Key',
    ];

    public function index()
    {
        $credentials = Credential::orderBy('service')->get();
        $knownServices = self::KNOWN_SERVICES;

        return view('admin.pages.credentials.index', compact('credentials', 'knownServices'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'credentials' => 'required|array',
        ]);

        foreach (array_keys(self::KNOWN_SERVICES) as $service) {
            $data = $request->input("credentials.{$service}", []);
            $value = trim((string) ($data['value'] ?? ''));
            $status = filter_var($data['status'] ?? true, FILTER_VALIDATE_BOOLEAN);

            $credential = Credential::where('service', $service)->first();

            $updateData = ['status' => $status, 'name' => self::KNOWN_SERVICES[$service]];

            if ($value !== '') {
                $updateData['value'] = $value;
                $updateData['key_hash'] = hash('sha256', $service . ':' . $value);
            }

            if ($credential) {
                if ($value !== '') {
                    $credential->update($updateData);
                } else {
                    $credential->update(['status' => $status]);
                }
            } elseif ($value !== '') {
                Credential::create(array_merge(['service' => $service], $updateData));
            }
        }

        return redirect()->route('admin.credentials.index')->with('success', 'Credentials updated successfully.');
    }
}
