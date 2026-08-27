@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-4 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.affiliates.index') }}">Affiliates</a></li>
                        <li class="breadcrumb-item active">{{ $account->slug }}</li>
                    </ol>
                </nav>
                <h4 class="fw-bold py-2 mb-0 text-dark">Affiliate Detail</h4>
            </div>
            <div class="col-auto">
                <a href="{{ route('admin.affiliates.index') }}" class="btn btn-outline-secondary me-2">Back</a>
                @can('affiliates.update')
                    <a href="{{ route('admin.affiliates.edit', $account->id) }}" class="btn btn-primary">Edit</a>
                @endcan
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @php
                                $statusClass = [
                                    'pending' => 'warning',
                                    'active' => 'success',
                                    'suspended' => 'danger',
                                ][$account->status] ?? 'secondary';
                            @endphp
                            <span class="badge bg-{{ $statusClass }}">{{ ucfirst($account->status) }}</span>
                        </div>

                        <p class="mb-1"><strong>User:</strong>
                            @if ($account->user)
                                {{ $account->user->name }} ({{ $account->user->email }})
                            @else
                                —
                            @endif
                        </p>
                        <p class="mb-1"><strong>Slug:</strong> <code>{{ $account->slug }}</code></p>
                        <p class="mb-1"><strong>Share link:</strong></p>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="shareUrl" readonly value="{{ $account->shareUrl() }}">
                            <button type="button" class="btn btn-outline-secondary" id="copyShareUrl">Copy</button>
                        </div>

                        <p class="mb-1"><strong>Default commission:</strong>
                            @if ($account->default_commission_type)
                                {{ str_replace('_', ' ', $account->default_commission_type) }}
                                — {{ number_format((float) $account->default_commission_value, 2) }}
                            @else
                                —
                            @endif
                        </p>
                        @if ($commission)
                            @if ($commission['type'] === \App\Models\AffiliateCommission::TYPE_FIXED_AMOUNT)
                                <p class="mb-3"><strong>Effective commission:</strong>
                                    ${{ number_format($commission['rate'], 2) }} fixed per order
                                    <span class="text-muted">(role bonuses do not apply to fixed amounts)</span>
                                </p>
                            @else
                                <div class="mb-3">
                                    <strong class="d-block mb-2">Commission breakdown</strong>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered mb-2">
                                            <thead>
                                                <tr>
                                                    <th>Source</th>
                                                    <th class="text-end">%</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>Account default</td>
                                                    <td class="text-end">{{ number_format($commission['base_rate'], 2) }}%</td>
                                                </tr>
                                                @forelse ($commission['breakdown'] as $row)
                                                    <tr>
                                                        <td>
                                                            Role:
                                                            <strong>{{ \App\Support\UserPermissions::roleLabel($row['role']) }}</strong>
                                                            <code class="small text-muted ms-1">{{ $row['role'] }}</code>
                                                        </td>
                                                        <td class="text-end">+{{ number_format($row['percentage'], 2) }}%</td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="2" class="text-muted">No role bonuses on this user</td>
                                                    </tr>
                                                @endforelse
                                                <tr class="table-light">
                                                    <td><strong>Effective total</strong>
                                                        @if ($commission['role_bonus'] > 0 && ($commission['base_rate'] + $commission['role_bonus']) > $commission['rate'])
                                                            <small class="text-muted d-block">Capped at {{ config('affiliate.max_commission_percentage', 15) }}%</small>
                                                        @endif
                                                    </td>
                                                    <td class="text-end"><strong>{{ number_format($commission['rate'], 2) }}%</strong></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <small class="text-muted">Discount codes can override the account default; role bonuses still apply to percentage commissions.</small>
                                </div>
                            @endif
                        @endif
                        <p class="mb-1"><strong>Payout method:</strong> {{ $account->payout_method ? ucfirst($account->payout_method) : '—' }}</p>
                        <p class="mb-3"><strong>Payout notes:</strong> {{ data_get($account->payout_details, 'notes', '—') }}</p>

                        <h6 class="text-dark mb-2">Referral commission limits</h6>
                        <p class="mb-1"><strong>Months after signup:</strong>
                            {{ (int) $account->referral_commission_months > 0 ? (int) $account->referral_commission_months.' months' : 'No limit' }}
                        </p>
                        <p class="mb-1"><strong>Max paid orders:</strong>
                            {{ (int) $account->referral_commission_max_orders > 0 ? (int) $account->referral_commission_max_orders : 'No limit' }}
                        </p>
                        <p class="mb-0"><strong>Max commission ($):</strong>
                            {{ (float) $account->referral_commission_max_amount > 0 ? number_format((float) $account->referral_commission_max_amount, 2) : 'No limit' }}
                        </p>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header">Linked affiliate discount codes</div>
                    <div class="card-body p-0">
                        @if ($account->discounts->isEmpty())
                            <p class="text-muted p-3 mb-0">No affiliate discount codes yet. Create one under Discounts with kind = Affiliate and this user as owner.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Code</th>
                                            <th>Name</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($account->discounts as $discount)
                                            <tr>
                                                <td><code>{{ $discount->code }}</code></td>
                                                <td>{{ $discount->name }}</td>
                                                <td>{{ ucfirst($discount->status) }}</td>
                                                <td>
                                                    @can('discounts.view')
                                                        <a href="{{ route('admin.discounts.show', $discount->id) }}">View</a>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="text-dark mb-3">Balances</h6>
                        <p class="mb-1"><strong>Pending:</strong> {{ number_format((float) $account->balance_pending, 2) }}</p>
                        <p class="mb-1"><strong>Available:</strong> {{ number_format((float) $account->balance_available, 2) }}</p>
                        <p class="mb-1"><strong>Paid:</strong> {{ number_format((float) $account->balance_paid, 2) }}</p>
                        <p class="mb-0"><strong>Lifetime sales:</strong> {{ number_format((float) $account->lifetime_sales, 2) }}</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <p class="mb-1"><strong>Created:</strong> {{ $account->created_at?->format('M d, Y H:i') }}</p>
                        <p class="mb-0"><strong>Updated:</strong> {{ $account->updated_at?->format('M d, Y H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $('#copyShareUrl').on('click', function() {
            var input = document.getElementById('shareUrl');
            input.select();
            navigator.clipboard.writeText(input.value).then(function() {
                toastr.success('Share link copied');
            }).catch(function() {
                document.execCommand('copy');
                toastr.success('Share link copied');
            });
        });
    </script>
@endsection
