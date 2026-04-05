<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AiModel;
use App\Models\Merchant;
use App\Models\Provider;

class IntegrationSettingsController extends Controller
{
    public function index()
    {
        $providers = Provider::query()->orderBy('type')->orderBy('name')->get();

        $accounts = Account::query()->with('provider')->orderBy('provider_id')->orderBy('id')->get();
        $aiAccounts = $accounts->filter(fn (Account $a) => $a->provider && $a->provider->type === Provider::TYPE_AI);
        $paymentAccounts = $accounts->filter(fn (Account $a) => $a->provider && $a->provider->type === Provider::TYPE_PAYMENT);

        $models = AiModel::query()->with(['provider', 'account'])->orderBy('provider_id')->orderBy('id')->get();
        $merchants = Merchant::query()->with(['provider', 'account'])->orderBy('id')->get();

        return view('admin.pages.integrations.index', compact(
            'providers',
            'aiAccounts',
            'paymentAccounts',
            'models',
            'merchants'
        ));
    }
}
