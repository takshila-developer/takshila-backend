@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold text-dark mb-4">Integrations</h4>
        <p class="text-muted small mb-4">Configure AI providers and API keys, image models, and Stripe checkout.</p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card mb-4" id="providers">
            <div class="card-body">
                <h5 class="card-title mb-3">Providers</h5>
                <p class="text-muted small">Seeded integrations (OpenAI, Gemini, FLUX, Stripe). Keys are stored under API accounts below.</p>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead><tr><th>Code</th><th>Name</th><th>Type</th></tr></thead>
                        <tbody>
                            @foreach ($providers as $p)
                                <tr>
                                    <td><code>{{ $p->code }}</code></td>
                                    <td>{{ $p->name }}</td>
                                    <td>{{ $p->type }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <h5 class="mb-3 mt-4">AI</h5>

        <div class="card mb-3" id="ai-keys">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">API keys</h5>
                    <a href="{{ route('admin.accounts.create', ['scope' => 'ai']) }}" class="btn btn-sm btn-primary"><i class="bx bx-plus"></i> Add</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Provider</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Default</th>
                                <th>Last used</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($aiAccounts as $a)
                                <tr>
                                    <td>{{ $a->provider->name ?? $a->provider_id }}</td>
                                    <td>{{ $a->name ?? '—' }}</td>
                                    <td>{{ $a->status ? 'Active' : 'Inactive' }}</td>
                                    <td>{{ $a->is_default ? 'Yes' : '—' }}</td>
                                    <td class="small text-muted">{{ $a->last_used_at?->diffForHumans() ?? '—' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.accounts.edit', $a) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No AI API accounts.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mb-4" id="ai-models">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">Image &amp; models</h5>
                    <a href="{{ route('admin.ai-models.create') }}" class="btn btn-sm btn-primary"><i class="bx bx-plus"></i> Add model</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Provider</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Account</th>
                                <th>Default</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($models as $m)
                                <tr>
                                    <td>{{ $m->provider->name ?? '—' }}</td>
                                    <td>{{ $m->name }}</td>
                                    <td>{{ $m->type }}</td>
                                    <td>{{ $m->account?->name ?? 'inherit' }}</td>
                                    <td>{{ $m->is_default ? 'Yes' : '—' }}</td>
                                    <td>{{ $m->status ? 'Active' : 'Off' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.ai-models.edit', $m) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No AI models.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <h5 class="mb-3 mt-4">Payments</h5>

        <div class="card mb-3" id="payment-keys">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">Stripe keys</h5>
                    <a href="{{ route('admin.accounts.create', ['scope' => 'payment']) }}" class="btn btn-sm btn-primary"><i class="bx bx-plus"></i> Add</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Provider</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Default</th>
                                <th>Last used</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($paymentAccounts as $a)
                                <tr>
                                    <td>{{ $a->provider->name ?? $a->provider_id }}</td>
                                    <td>{{ $a->name ?? '—' }}</td>
                                    <td>{{ $a->status ? 'Active' : 'Inactive' }}</td>
                                    <td>{{ $a->is_default ? 'Yes' : '—' }}</td>
                                    <td class="small text-muted">{{ $a->last_used_at?->diffForHumans() ?? '—' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.accounts.edit', $a) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No payment accounts.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mb-4" id="merchants">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">Merchants</h5>
                    <a href="{{ route('admin.merchants.create') }}" class="btn btn-sm btn-primary"><i class="bx bx-plus"></i> Add merchant</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Name</th><th>Provider</th><th>Account</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($merchants as $m)
                                <tr>
                                    <td>{{ $m->name }}</td>
                                    <td>{{ $m->provider->name ?? '—' }}</td>
                                    <td>{{ $m->account->name ?? $m->account_id }}</td>
                                    <td>{{ $m->status ? 'Active' : 'Off' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.merchants.edit', $m) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No merchants.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
