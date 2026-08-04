@extends('admin.layouts.app')

@section('content')
    @include('admin.partials.list-filter-assets')

    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold py-3 mb-0 text-dark">Users</h4>
            @can('users.create')
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                    <i class="mdi mdi-plus"></i> Create User
                </a>
            @endcan
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif
        <div id="usersFlash" class="alert d-none" role="alert"></div>

        @php $statsMax = max(1, $stats['total'], $stats['active'], $stats['artisans'], $stats['verified'], $stats['new_this_month']); @endphp
        <div class="row mb-2">
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-account-group mdi-36px text-primary mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Total</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['total']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-primary" style="width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-account-check mdi-36px text-success mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Active</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['active']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: {{ min(100, ($stats['active'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-hammer-wrench mdi-36px text-info mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Artisans</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['artisans']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-info" style="width: {{ min(100, ($stats['artisans'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-email-check mdi-36px text-warning mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Verified</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['verified']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: {{ min(100, ($stats['verified'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-clipboard-check mdi-36px text-secondary mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">Onboarded</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['onboarded']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-secondary" style="width: {{ min(100, ($stats['onboarded'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-account-plus mdi-36px text-danger mr-3"></i>
                            <div>
                                <span class="fw-semibold d-block mb-1 text-dark">New Month</span>
                                <h3 class="card-title mb-0">{{ number_format($stats['new_this_month']) }}</h3>
                            </div>
                        </div>
                        <div class="progress shadow-sm mt-3" style="height: 8px;">
                            <div class="progress-bar bg-danger" style="width: {{ min(100, ($stats['new_this_month'] / $statsMax) * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3" id="usersFilters">
            <div class="card-body py-3">
                <div class="admin-filters-inline">
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterActive">Status</label>
                        <select id="filterActive" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterArtisan">Artisan</label>
                        <select id="filterArtisan" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterVerified">Email</label>
                        <select id="filterVerified" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="1">Verified</option>
                            <option value="0">Unverified</option>
                        </select>
                    </div>
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterOnboarded">Onboarded</label>
                        <select id="filterOnboarded" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="admin-filter-item">
                        <label class="form-label mb-1 small text-muted" for="filterRole">Role</label>
                        <select id="filterRole" class="form-control form-control-sm">
                            <option value="">All roles</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}">{{ \App\Support\UserPermissions::roleLabel($role->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    @include('admin.partials.list-filter-dates')
                    <div class="admin-filter-actions">
                        <button type="button" id="resetFilters" class="btn btn-sm btn-light">Reset</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive text-nowrap p-3">
                <table id="usersTable" class="table table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Avatar</th>
                            <th>Name</th>
                            <th>User</th>
                            <th>Artisan</th>
                            <th>Joined</th>
                            <th>Last seen</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
    $(document).ready(function () {
        function showFlash(type, message) {
            var $el = $('#usersFlash');
            $el.removeClass('d-none alert-success alert-danger')
                .addClass(type === 'success' ? 'alert-success' : 'alert-danger')
                .text(message);
        }

        var dateControls = AdminListFilters.initDateControls({
            rangeSelector: '#filterDateRange',
            onChange: function () { table.ajax.reload(); }
        });

        function filters() {
            return Object.assign({
                active: $('#filterActive').val(),
                is_artisan: $('#filterArtisan').val(),
                email_verified: $('#filterVerified').val(),
                is_onboarded: $('#filterOnboarded').val(),
                role: $('#filterRole').val(),
            }, dateControls.getDates());
        }

        var table = $('#usersTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            order: [[0, 'desc']],
            ajax: {
                url: "{{ route('admin.users.index') }}",
                data: function (d) {
                    Object.assign(d, filters());
                }
            },
            columns: [
                { data: 'id', name: 'id' },
                { data: 'avatar', name: 'avatar', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'user_info', name: 'user_info', orderable: false, searchable: true },
                { data: 'artisan', name: 'is_artisan', orderable: true, searchable: false },
                { data: 'joined', name: 'joined', searchable: false },
                { data: 'last_seen', name: 'last_seen', searchable: false },
                { data: 'status', name: 'active', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });

        $('#usersFilters').on('change', 'select', function () {
            table.ajax.reload();
        });

        $('#resetFilters').on('click', function () {
            $('#filterActive, #filterArtisan, #filterVerified, #filterOnboarded, #filterRole').val('');
            dateControls.reset();
            table.ajax.reload();
        });

        $(document).on('change', '.toggle-status', function () {
            var $input = $(this);
            var userId = $input.data('id');
            var previous = ! $input.prop('checked');

            $.post("{{ route('admin.users.toggle-status') }}", {
                id: userId,
                _token: "{{ csrf_token() }}"
            })
            .done(function () {
                table.ajax.reload(null, false);
            })
            .fail(function (xhr) {
                $input.prop('checked', previous);
                showFlash('danger', xhr.responseJSON?.message || 'Unable to update status.');
            });
        });

        $(document).on('click', '.delete-user', function () {
            var userId = $(this).data('id');
            if (!confirm('Delete this user? This cannot be undone.')) {
                return;
            }

            $.ajax({
                url: "{{ url('/portal/users') }}/" + userId,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" }
            })
            .done(function (res) {
                showFlash('success', res.message || 'User deleted.');
                table.ajax.reload(null, false);
            })
            .fail(function (xhr) {
                showFlash('danger', xhr.responseJSON?.message || 'Unable to delete user.');
            });
        });
    });
</script>
@endsection
