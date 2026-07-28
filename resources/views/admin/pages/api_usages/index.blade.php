@extends('admin.layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="fw-bold py-3 mb-4 text-dark">API Usage</h4>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">Kind</label>
                    <select id="filterKind" class="form-control">
                        <option value="">All</option>
                        <option value="image_generation">image_generation</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">Provider</label>
                    <select id="filterProvider" class="form-control">
                        <option value="">All</option>
                        <option value="openai">openai</option>
                        <option value="gemini">gemini</option>
                        <option value="flux">flux</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">Success</label>
                    <select id="filterSuccess" class="form-control">
                        <option value="">All</option>
                        <option value="1">Success</option>
                        <option value="0">Failed</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">From</label>
                    <input id="filterFrom" type="date" class="form-control" />
                </div>
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">To</label>
                    <input id="filterTo" type="date" class="form-control" />
                </div>
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">User</label>
                    <input id="filterUser" type="text" class="form-control" placeholder="name or email" />
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button id="applyFilters" class="btn btn-primary">Apply</button>
                <button id="resetFilters" class="btn btn-light">Reset</button>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive text-nowrap">
                <table id="apiUsageTable" class="table table-striped table-bordered nowrap">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Time</th>
                            <th>Kind</th>
                            <th>Provider</th>
                            <th>Model</th>
                            <th>User</th>
                            <th>Status</th>
                            <th>Latency</th>
                            <th>Tokens</th>
                            <th>Cost</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Usage Details Modal -->
<div class="modal fade" id="usageModal" tabindex="-1" aria-labelledby="usageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content bg-white text-dark">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-dark" id="usageModalLabel">API Usage Detail</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-lg-4">
                        <div class="mb-2"><strong>ID:</strong> <span id="uId"></span></div>
                        <div class="mb-2"><strong>Time:</strong> <span id="uTime"></span></div>
                        <div class="mb-2"><strong>Kind:</strong> <span id="uKind"></span></div>
                        <div class="mb-2"><strong>Provider:</strong> <span id="uProvider"></span></div>
                        <div class="mb-2"><strong>Model:</strong> <span id="uModel"></span></div>
                        <div class="mb-2"><strong>Status:</strong> <span id="uStatus"></span></div>
                        <div class="mb-2"><strong>Status Code:</strong> <span id="uStatusCode"></span></div>
                        <div class="mb-2"><strong>Latency:</strong> <span id="uLatency"></span></div>
                        <div class="mb-2"><strong>Tokens:</strong> <span id="uTokens"></span></div>
                        <div class="mb-2"><strong>Cost:</strong> <span id="uCost"></span></div>
                        <div class="mb-2"><strong>User:</strong> <span id="uUser"></span></div>
                        <div class="mb-2"><strong>Error:</strong> <span id="uError" class="text-danger"></span></div>
                    </div>
                    <div class="col-lg-8">
                        <h6 class="text-dark">Request JSON</h6>
                        <pre class="bg-light p-2 rounded" style="max-height: 260px; overflow:auto;" id="uRequest"></pre>
                        <h6 class="text-dark mt-3">Response JSON</h6>
                        <pre class="bg-light p-2 rounded" style="max-height: 260px; overflow:auto;" id="uResponse"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    $(document).ready(function() {
        function filters() {
            return {
                kind: $('#filterKind').val(),
                provider_code: $('#filterProvider').val(),
                success: $('#filterSuccess').val(),
                date_from: $('#filterFrom').val(),
                date_to: $('#filterTo').val(),
                user: $('#filterUser').val(),
            };
        }

        var table = $('#apiUsageTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            order: [
                [1, 'desc']
            ],
            ajax: {
                url: "{{ route('admin.api-usages.index') }}",
                data: function(d) {
                    Object.assign(d, filters());
                }
            },
            columns: [{
                    data: 'id',
                    name: 'id'
                },
                {
                    data: 'created_at',
                    name: 'created_at'
                },
                {
                    data: 'kind',
                    name: 'kind'
                },
                {
                    data: 'provider_code',
                    name: 'provider_code'
                },
                {
                    data: 'model_name',
                    name: 'model_name'
                },
                {
                    data: 'user',
                    name: 'user',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'success',
                    name: 'success',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'latency',
                    name: 'latency_ms',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'tokens',
                    name: 'total_tokens',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'cost',
                    name: 'cost_usd',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false
                }
            ]
        });

        $('#applyFilters').on('click', function() {
            table.ajax.reload();
        });

        $('#resetFilters').on('click', function() {
            $('#filterKind').val('');
            $('#filterProvider').val('');
            $('#filterSuccess').val('');
            $('#filterFrom').val('');
            $('#filterTo').val('');
            $('#filterUser').val('');
            table.ajax.reload();
        });

        function pretty(obj) {
            if (obj === null || obj === undefined) return '—';
            try {
                return JSON.stringify(obj, null, 2);
            } catch (e) {
                return String(obj);
            }
        }

        $(document).on('click', '.view-usage', function() {
            var id = $(this).data('id');
            $.get("{{ url('/portal/api-usages') }}/" + id, function(u) {
                $('#uId').text(u.id ?? '—');
                $('#uTime').text(u.created_at ?? '—');
                $('#uKind').text(u.kind ?? '—');
                $('#uProvider').text(u.provider_code ?? '—');
                $('#uModel').text(u.model_name ?? '—');
                $('#uStatus').html(u.success ? '<span class="badge bg-success">Success</span>' : '<span class="badge bg-danger">Failed</span>');
                $('#uStatusCode').text(u.status_code ?? '—');
                $('#uLatency').text(u.latency_ms !== null ? (u.latency_ms + ' ms') : '—');
                $('#uTokens').text(u.total_tokens ?? '—');
                $('#uCost').text(u.cost_usd ?? '—');
                $('#uUser').text(u.user ? ((u.user.name ?? 'User') + ' (' + (u.user.email ?? '') + ')') : '—');
                $('#uError').text(u.error_message ?? '');
                $('#uRequest').text(pretty(u.request_json));
                $('#uResponse').text(pretty(u.response_json));
                $('#usageModal').modal('show');
            });
        });
    });
</script>
@endsection

