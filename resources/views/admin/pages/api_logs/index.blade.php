@extends('admin.layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="fw-bold py-3 mb-4 text-dark">API Logs</h4>

    @if (!empty($stats['error']))
        <div class="alert alert-warning">{{ $stats['error'] }}</div>
    @endif

    <div class="row mb-3">
        <div class="col-lg-3 col-md-6 col-12 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Requests</p>
                    <h4 class="mb-0 text-dark">{{ number_format($stats['total']) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Avg Latency</p>
                    <h4 class="mb-0 text-dark">{{ number_format($stats['avg_latency_ms'], 2) }} ms</h4>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Success Rate (2xx)</p>
                    <h4 class="mb-0 text-dark">{{ $stats['success_rate'] }}%</h4>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Authenticated Requests</p>
                    <h4 class="mb-0 text-dark">{{ number_format($stats['authenticated_count']) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">Event</label>
                    <input id="filterEvent" type="text" class="form-control" placeholder="api_request" />
                </div>
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">Method</label>
                    <select id="filterMethod" class="form-control">
                        <option value="">All</option>
                        <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="PATCH">PATCH</option>
                        <option value="DELETE">DELETE</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">Status Code</label>
                    <input id="filterStatusCode" type="number" class="form-control" placeholder="200" />
                </div>
                <div class="col-lg-2 col-md-4 col-12">
                    <label class="form-label">Authenticated</label>
                    <select id="filterAuthenticated" class="form-control">
                        <option value="">All</option>
                        <option value="1">Yes</option>
                        <option value="0">No</option>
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
                <div class="col-lg-12 col-md-8 col-12">
                    <label class="form-label">URL contains</label>
                    <input id="filterUrl" type="text" class="form-control" placeholder="/api/v1/categories" />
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
                <table id="apiLogsTable" class="table table-striped table-bordered nowrap">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Request Time</th>
                            <th>Event</th>
                            <th>Endpoint</th>
                            <th>Handler</th>
                            <th>User ID</th>
                            <th>Auth</th>
                            <th>Status</th>
                            <th>Latency</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="logModal" tabindex="-1" aria-labelledby="logModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content bg-white text-dark">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-dark" id="logModalLabel">API Log Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-lg-4">
                        <div class="mb-2"><strong>ID:</strong> <span id="lId"></span></div>
                        <div class="mb-2"><strong>Trace ID:</strong> <span id="lTraceId"></span></div>
                        <div class="mb-2"><strong>Event:</strong> <span id="lEvent"></span></div>
                        <div class="mb-2"><strong>Method:</strong> <span id="lMethod"></span></div>
                        <div class="mb-2"><strong>URL:</strong> <span id="lUrl"></span></div>
                        <div class="mb-2"><strong>Controller:</strong> <span id="lController"></span></div>
                        <div class="mb-2"><strong>Action:</strong> <span id="lAction"></span></div>
                        <div class="mb-2"><strong>User ID:</strong> <span id="lUserId"></span></div>
                        <div class="mb-2"><strong>Authenticated:</strong> <span id="lAuthenticated"></span></div>
                        <div class="mb-2"><strong>Status Code:</strong> <span id="lStatusCode"></span></div>
                        <div class="mb-2"><strong>Latency:</strong> <span id="lLatency"></span></div>
                        <div class="mb-2"><strong>Request Time:</strong> <span id="lRequestTime"></span></div>
                        <div class="mb-2"><strong>Response Time:</strong> <span id="lResponseTime"></span></div>
                        <div class="mb-2"><strong>Created At:</strong> <span id="lCreatedAt"></span></div>
                    </div>
                    <div class="col-lg-8">
                        <h6 class="text-dark">Payload</h6>
                        <pre class="bg-light p-2 rounded" style="max-height: 520px; overflow:auto;" id="lPayload"></pre>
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
                event: $('#filterEvent').val(),
                request_method: $('#filterMethod').val(),
                status_code: $('#filterStatusCode').val(),
                authenticated: $('#filterAuthenticated').val(),
                date_from: $('#filterFrom').val(),
                date_to: $('#filterTo').val(),
                request_url: $('#filterUrl').val(),
            };
        }

        var table = $('#apiLogsTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            order: [
                [1, 'desc']
            ],
            ajax: {
                url: "{{ route('admin.api-logs.index') }}",
                data: function(d) {
                    Object.assign(d, filters());
                }
            },
            columns: [{
                    data: 'id',
                    name: 'id'
                },
                {
                    data: 'request_time',
                    name: 'request_time'
                },
                {
                    data: 'event',
                    name: 'event'
                },
                {
                    data: 'endpoint',
                    name: 'request_url',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'handler',
                    name: 'controller',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'user_id',
                    name: 'user_id'
                },
                {
                    data: 'auth',
                    name: 'authenticated',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'status',
                    name: 'status_code',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'latency',
                    name: 'processing_time_ms',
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
            $('#filterEvent').val('');
            $('#filterMethod').val('');
            $('#filterStatusCode').val('');
            $('#filterAuthenticated').val('');
            $('#filterFrom').val('');
            $('#filterTo').val('');
            $('#filterUrl').val('');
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

        $(document).on('click', '.view-log', function() {
            var id = $(this).data('id');
            $.get("{{ url('/admin/api-logs') }}/" + id, function(log) {
                $('#lId').text(log.id ?? '—');
                $('#lTraceId').text(log.trace_id ?? '—');
                $('#lEvent').text(log.event ?? '—');
                $('#lMethod').text(log.request_method ?? '—');
                $('#lUrl').text(log.request_url ?? '—');
                $('#lController').text(log.controller ?? '—');
                $('#lAction').text(log.action ?? '—');
                $('#lUserId').text(log.user_id ?? '—');
                $('#lAuthenticated').html(log.authenticated ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-light text-dark">No</span>');
                $('#lStatusCode').text(log.status_code ?? '—');
                $('#lLatency').text(log.processing_time_ms !== null ? (log.processing_time_ms + ' ms') : '—');
                $('#lRequestTime').text(log.request_time ?? '—');
                $('#lResponseTime').text(log.response_time ?? '—');
                $('#lCreatedAt').text(log.created_at ?? '—');
                $('#lPayload').text(pretty(log.payload));
                $('#logModal').modal('show');
            });
        });
    });
</script>
@endsection
