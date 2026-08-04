@extends('admin.layouts.app')

@push('styles')
<style>
    .api-dash .chart-box { position: relative; height: 300px; width: 100%; }
    .api-dash .chart-box.sm { height: 240px; }
    .api-dash .clickable-row { cursor: pointer; }
    .api-dash .clickable-row:hover { background-color: rgba(85, 110, 230, 0.06); }
    .api-dash .endpoint-chip {
        display: inline-block; max-width: 100%; padding: 2px 8px;
        background: rgba(85, 110, 230, 0.12); color: #556ee6;
        border-radius: 4px; font-size: 12px; word-break: break-all;
    }
    .api-dash .badge-status { font-size: 11px; padding: 3px 8px; border-radius: 999px; }
    .api-dash .badge-2xx { background: #d1fae5; color: #065f46; }
    .api-dash .badge-4xx { background: #fef3c7; color: #92400e; }
    .api-dash .badge-5xx { background: #fee2e2; color: #991b1b; }
    .api-dash .kpi-card { cursor: pointer; }
    .api-dash .kpi-card:hover { box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,.075); }
    .api-dash #dashContent { position: relative; min-height: 320px; }
    .api-dash #logsContent { position: relative; min-height: 280px; }
    .api-dash .dash-loader,
    .api-dash .logs-loader {
        position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 20;
        display: flex; align-items: center; justify-content: center;
        background: rgba(255, 255, 255, 0.92);
    }
    .api-dash .dash-loader.d-none,
    .api-dash .logs-loader.d-none { display: none !important; }
    .api-dash .nav-tabs .nav-link { color: #566a7f; font-weight: 500; }
    .api-dash .nav-tabs .nav-link.active { color: #556ee6; font-weight: 600; }
    .api-dash .status-chips .btn { font-size: 12px; padding: 3px 10px; }
    .api-dash .status-chips .btn.active {
        background: #556ee6; border-color: #556ee6; color: #fff;
    }
    .api-dash .status-chips .btn.active-errors {
        background: #ef4444; border-color: #ef4444; color: #fff;
    }
    .api-dash .status-chips .btn.active-5xx {
        background: #b91c1c; border-color: #b91c1c; color: #fff;
    }
    .api-dash .status-chips .btn.active-4xx {
        background: #d97706; border-color: #d97706; color: #fff;
    }
    .api-dash .err-split { font-size: 12px; }
    .api-dash .err-split strong { color: #1f2937; }
</style>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y api-dash">

    <h4 class="fw-bold py-3 mb-1 text-dark"><span class="text-dark fw-semibold">API Analytics</span></h4>
    <p class="text-muted mb-4">Performance, traffic, errors &amp; database insights</p>

    <div id="dashError" class="alert alert-danger d-none"></div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-end">
            <div class="col-md-2 col-6 mb-2">
                <label class="form-label small text-muted">From</label>
                <input type="date" id="fFrom" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 col-6 mb-2">
                <label class="form-label small text-muted">To</label>
                <input type="date" id="fTo" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 col-6 mb-2">
                <label class="form-label small text-muted">Method</label>
                <select id="fMethod" class="form-control form-control-sm">
                    <option value="">All</option>
                    <option>GET</option><option>POST</option><option>PUT</option><option>PATCH</option><option>DELETE</option>
                </select>
            </div>
            <div class="col-md-2 col-6 mb-2">
                <label class="form-label small text-muted">Status code</label>
                <input type="number" id="fStatus" class="form-control form-control-sm" placeholder="e.g. 500">
            </div>
            <div class="col-md-2 col-6 mb-2">
                <label class="form-label small text-muted">Auth</label>
                <select id="fAuth" class="form-control form-control-sm">
                    <option value="">All</option>
                    <option value="1">Authenticated</option>
                    <option value="0">Guest</option>
                </select>
            </div>
            <div class="col-md-2 col-6 mb-2">
                <label class="form-label small text-muted">Interval</label>
                <select id="fInterval" class="form-control form-control-sm">
                    <option value="minute">Minute</option>
                    <option value="hour" selected>Hour</option>
                    <option value="day">Day</option>
                </select>
            </div>
            <div class="col-md-8 col-12 mb-2">
                <label class="form-label small text-muted">Endpoint</label>
                <input type="text" id="fEndpoint" class="form-control form-control-sm" placeholder="Path (/api/v1/...) or full endpoint (GET /api/v1/...)">
            </div>
            <div class="col-md-4 col-12 mb-2">
                <label class="form-label small text-muted d-block">Status class</label>
                <input type="hidden" id="fStatusClass" value="">
                <div class="btn-group btn-group-sm status-chips w-100" role="group" id="statusChips">
                    <button type="button" class="btn btn-outline-secondary active" data-class="">All</button>
                    <button type="button" class="btn btn-outline-secondary" data-class="errors">Errors</button>
                    <button type="button" class="btn btn-outline-secondary" data-class="5xx">5xx</button>
                    <button type="button" class="btn btn-outline-secondary" data-class="4xx">4xx</button>
                </div>
            </div>
            <div class="col-12 mb-2 d-flex">
                <button class="btn btn-primary btn-sm mr-2" id="btnApply">Apply filters</button>
                <button class="btn btn-light btn-sm mr-2" id="btnReset">Reset</button>
                <button class="btn btn-outline-danger btn-sm" id="btnViewErrorsLog" title="Filter to errors and open Request Log">View errors in log</button>
            </div>
        </div>
        </div>
    </div>

    <div id="endpointDetail" class="card mb-4 d-none">
        <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <h5 class="text-dark fw-semibold mb-1">Endpoint Details</h5>
                <span class="endpoint-chip" id="endpointLabel"></span>
            </div>
            <button class="btn btn-sm btn-light" id="clearEndpoint">Clear</button>
        </div>
        <div class="row" id="endpointStats"></div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="tabAnalyticsLink" data-toggle="tab" href="#tabAnalytics" role="tab">Analytics</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tabLogsLink" data-toggle="tab" href="#tabLogs" role="tab">Request Log</a>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tabAnalytics" role="tabpanel">
    {{-- 1. Overview --}}
    <div id="dashContent">
        <div id="dashLoader" class="dash-loader">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status" style="width: 2.5rem; height: 2.5rem;">
                    <span class="sr-only">Loading…</span>
                </div>
                <p class="text-muted mt-3 mb-0">Loading analytics…</p>
            </div>
        </div>

    <h5 class="mb-3 text-dark fw-semibold">Overview</h5>
    <div class="row mb-4" id="kpiRow"></div>

    {{-- 2. Traffic --}}
    <h5 class="mb-3 text-dark fw-semibold">Traffic Analytics</h5>
    <div class="row mb-4">
        <div class="col-lg-8 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-1 text-dark">Requests Over Time</span>
                    <div class="chart-box"><canvas id="chartTraffic"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="card mb-4">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-1 text-dark">Requests / min</span>
                    <h3 class="card-title mb-0 text-dark" id="rpmVal">—</h3>
                    <small class="text-muted">Peak hour: <span id="peakHour">—</span></small>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Auth vs Guest</span>
                    <div class="chart-box sm"><canvas id="chartAuth"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Top Endpoints</span>
                    <div class="chart-box"><canvas id="chartTopEndpoints"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">HTTP Methods</span>
                    <div class="chart-box"><canvas id="chartMethods"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Performance --}}
    <h5 class="mb-3 text-dark fw-semibold">Performance Analytics</h5>
    <div class="row mb-3" id="perfStats"></div>
    <div class="row mb-4">
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Response Time Trend (P50 / P90 / P95 / P99)</span>
                    <div class="chart-box"><canvas id="chartPerfTrend"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Latency Distribution</span>
                    <div class="chart-box"><canvas id="chartHistogram"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Slowest Endpoints (P95)</span>
                    <div class="chart-box sm"><canvas id="chartSlowest"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Errors --}}
    <h5 class="mb-3 text-dark fw-semibold">Error Analytics</h5>
    <div class="row mb-4">
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-1 text-dark">Total Errors (4xx + 5xx)</span>
                    <h3 class="card-title mb-0 text-danger" id="totalErrors">—</h3>
                    <small class="text-muted d-block">Success: <strong id="errSuccess">—</strong>% · Error: <strong id="errRate">—</strong>%</small>
                    <div class="err-split text-muted mt-2">
                        <span>4xx: <strong id="err4xx">—</strong></span>
                        <span class="mx-2">·</span>
                        <span>5xx: <strong id="err5xx">—</strong></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Errors Over Time</span>
                    <div class="chart-box sm"><canvas id="chartErrors"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Status Codes</span>
                    <div class="chart-box sm"><canvas id="chartStatus"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Top Endpoints by Errors</span>
                    <div class="chart-box sm"><canvas id="chartErrEndpoints"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold text-dark">Recent Errors</span>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="btnOpenRecentInLog">Open in Request Log</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light"><tr>
                                <th>ID</th><th>Time</th><th>Method</th><th>URL</th><th>Status</th><th>ms</th>
                            </tr></thead>
                            <tbody id="recentErrorsBody">
                                <tr><td colspan="6" class="text-muted text-center py-3">No recent errors</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. Database --}}
    <h5 class="mb-3 text-dark fw-semibold">Database Analytics</h5>
    <div class="row mb-3">
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-1 text-dark">Avg Query Count</span>
                    <h3 class="card-title mb-0 text-dark" id="dbAvgCount">—</h3>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-1 text-dark">Avg Query Time</span>
                    <h3 class="card-title mb-0 text-dark" id="dbAvgTime">—</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="row mb-4">
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">DB Time by Endpoint</span>
                    <div class="chart-box"><canvas id="chartDbTime"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-body">
                    <span class="fw-semibold d-block mb-2 text-dark">Query Count by Endpoint</span>
                    <div class="chart-box"><canvas id="chartDbCount"></canvas></div>
                </div>
            </div>
        </div>
    </div>
        </div>
        </div>

        <div class="tab-pane fade" id="tabLogs" role="tabpanel">
            <div id="logsContent">
                <div id="logsLoader" class="logs-loader d-none">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status" style="width: 2.5rem; height: 2.5rem;">
                            <span class="sr-only">Loading…</span>
                        </div>
                        <p class="text-muted mt-3 mb-0">Loading request logs…</p>
                    </div>
                </div>

                <p class="text-muted mb-3">Click a row to inspect the full request payload.</p>
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0">
                                <thead class="table-light"><tr>
                                    <th>ID</th><th>Time</th><th>Method</th><th>URL</th><th>Status</th><th>ms</th><th>DB Q</th><th>Auth</th>
                                </tr></thead>
                                <tbody id="logsBody"><tr><td colspan="8" class="text-muted text-center py-4">Switch to this tab or apply filters to load logs.</td></tr></tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <small class="text-muted" id="logsMeta"></small>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-light" id="logsPrev">Prev</button>
                                <button class="btn btn-light" id="logsNext">Next</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="logModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request Detail</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body"><pre id="logDetail" class="mb-0" style="max-height:70vh;overflow:auto;font-size:12px;"></pre></div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(function() {
    var charts = {};
    var logsPage = 1;
    var textColor = '#6b7280';
    var gridColor = 'rgba(0,0,0,.06)';
    var primaryColor = '#556ee6';
    var dashLoading = 0;
    var logsLoading = 0;

    function showLoader() {
        dashLoading++;
        $('#dashLoader').removeClass('d-none');
        $('#btnApply, #btnReset, #clearEndpoint').prop('disabled', true);
    }

    function hideLoader() {
        dashLoading = Math.max(0, dashLoading - 1);
        if (dashLoading === 0) {
            $('#dashLoader').addClass('d-none');
            $('#btnApply, #btnReset, #clearEndpoint').prop('disabled', false);
        }
    }

    function showLogsLoader() {
        logsLoading++;
        $('#logsLoader').removeClass('d-none');
        $('#btnApply, #btnReset, #clearEndpoint, #logsPrev, #logsNext').prop('disabled', true);
    }

    function hideLogsLoader() {
        logsLoading = Math.max(0, logsLoading - 1);
        if (logsLoading === 0) {
            $('#logsLoader').addClass('d-none');
            $('#btnApply, #btnReset, #clearEndpoint, #logsPrev, #logsNext').prop('disabled', false);
        }
    }

    function isLogsTabActive() {
        return $('#tabLogs').hasClass('active');
    }

    function applyFilters() {
        loadDashboard();
        if (isLogsTabActive()) {
            loadLogs(1);
        }
    }

    function syncStatusChips() {
        var cls = $('#fStatusClass').val() || '';
        $('#statusChips .btn').removeClass('active active-errors active-5xx active-4xx');
        $('#statusChips .btn').each(function() {
            if (($(this).data('class') || '') === cls) {
                var activeClass = 'active';
                if (cls === 'errors') activeClass += ' active-errors';
                else if (cls === '5xx') activeClass += ' active-5xx';
                else if (cls === '4xx') activeClass += ' active-4xx';
                $(this).addClass(activeClass);
            }
        });
    }

    function setStatusClass(cls, clearExact) {
        $('#fStatusClass').val(cls || '');
        if (clearExact !== false) {
            $('#fStatus').val('');
        }
        syncStatusChips();
    }

    function setExactStatus(code) {
        $('#fStatus').val(code || '');
        $('#fStatusClass').val('');
        syncStatusChips();
    }

    function openLogsTab() {
        $('#tabLogsLink').tab('show');
    }

    function filters() {
        return {
            date_from: $('#fFrom').val(),
            date_to: $('#fTo').val(),
            request_method: $('#fMethod').val(),
            status_code: $('#fStatus').val(),
            status_class: $('#fStatusClass').val(),
            authenticated: $('#fAuth').val(),
            endpoint: ($('#fEndpoint').val() || '').trim(),
            interval: $('#fInterval').val()
        };
    }

    function fmt(n, suffix) { return n == null ? '—' : Number(n).toLocaleString() + (suffix || ''); }
    function fmtMs(n) { return n == null ? '—' : Number(n).toFixed(2) + ' ms'; }

    function destroyChart(id) { if (charts[id]) { charts[id].destroy(); delete charts[id]; } }

    function baseOptions(extra) {
        return Object.assign({
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { labels: { color: textColor } } },
            scales: {
                x: { ticks: { color: textColor }, grid: { color: gridColor } },
                y: { ticks: { color: textColor }, grid: { color: gridColor }, beginAtZero: true }
            }
        }, extra || {});
    }

    function hBar(id, labels, values, onClick) {
        destroyChart(id);
        var ctx = document.getElementById(id).getContext('2d');
        charts[id] = new Chart(ctx, {
            type: 'bar',
            data: { labels: labels, datasets: [{ data: values, backgroundColor: primaryColor }] },
            options: baseOptions({
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                onClick: function(e, els) {
                    if (els.length && onClick) onClick(labels[els[0].index]);
                }
            })
        });
    }

    function donut(id, labels, values, onClick) {
        destroyChart(id);
        var colors = [primaryColor,'#06b6d4','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899'];
        charts[id] = new Chart(document.getElementById(id), {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: values, backgroundColor: colors }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { color: textColor, boxWidth: 12 } } },
                onClick: function(e, els) {
                    if (els.length && onClick) onClick(labels[els[0].index]);
                }
            }
        });
    }

    function line(id, labels, datasets) {
        destroyChart(id);
        charts[id] = new Chart(document.getElementById(id), {
            type: 'line',
            data: { labels: labels, datasets: datasets },
            options: baseOptions({ plugins: { legend: { position: 'top' } } })
        });
    }

    function renderKpis(o) {
        var items = [
            { label: 'Total Requests', value: fmt(o.total_requests), key: 'all' },
            { label: 'Requests Today', value: fmt(o.requests_today), key: 'today' },
            { label: 'Avg Response', value: fmtMs(o.avg_response_ms), key: 'perf' },
            { label: 'P95 Response', value: fmtMs(o.p95_ms), key: 'perf' },
            { label: 'Success Rate', value: o.success_rate + '%', key: 'success' },
            { label: 'Error Rate', value: o.error_rate + '%', key: 'errors' },
            { label: 'Active Endpoints', value: fmt(o.active_endpoints), key: 'endpoints' }
        ];
        $('#kpiRow').html(items.map(function(i) {
            return '<div class="col-6 col-md-4 col-xl mb-4"><div class="card kpi-card" data-drill="'+i.key+'">' +
                '<div class="card-body"><span class="fw-semibold d-block mb-1 text-dark">'+i.label+'</span>' +
                '<h3 class="card-title mb-0 text-dark">'+i.value+'</h3></div></div></div>';
        }).join(''));
    }

    function renderPerfStats(p) {
        var s = [
            ['Average', p.avg_ms], ['P50', p.p50_ms], ['P90', p.p90_ms], ['P95', p.p95_ms], ['P99', p.p99_ms],
            ['Fastest', p.min_ms], ['Slowest', p.max_ms]
        ];
        $('#perfStats').html(s.map(function(x) {
            return '<div class="col-6 col-md-3 col-lg mb-4"><div class="card"><div class="card-body py-2 px-3">' +
                '<span class="small text-muted d-block">'+x[0]+'</span><div class="fw-semibold text-dark">'+fmtMs(x[1])+'</div></div></div></div>';
        }).join(''));
    }

    function renderEndpointDetail(ep, label) {
        if (!ep) { $('#endpointDetail').addClass('d-none'); return; }
        $('#endpointDetail').removeClass('d-none');
        $('#endpointLabel').text(label);
        var stats = [
            ['Total Requests', fmt(ep.total_requests)],
            ['Avg Response', fmtMs(ep.avg_response_ms)],
            ['P95 Response', fmtMs(ep.p95_ms)],
            ['Error Rate', ep.error_rate + '%'],
            ['Avg DB Time', fmtMs(ep.avg_db_time_ms)],
            ['Avg Query Count', ep.avg_query_count]
        ];
        $('#endpointStats').html(stats.map(function(s) {
            return '<div class="col-6 col-md-4 col-lg-2 mb-2"><span class="small text-muted d-block">'+s[0]+'</span><div class="fw-semibold text-dark">'+s[1]+'</div></div>';
        }).join(''));
    }

    function selectEndpoint(ep) {
        $('#fEndpoint').val(ep);
        applyFilters();
        $('html,body').animate({ scrollTop: $('#endpointDetail').offset().top - 80 }, 300);
    }

    function selectErrorEndpoint(ep) {
        $('#fEndpoint').val(ep);
        setStatusClass('errors');
        applyFilters();
        openLogsTab();
    }

    function renderRecentErrors(rows) {
        rows = rows || [];
        if (!rows.length) {
            $('#recentErrorsBody').html('<tr><td colspan="6" class="text-muted text-center py-3">No recent errors</td></tr>');
            return;
        }
        $('#recentErrorsBody').html(rows.map(function(l) {
            return '<tr class="clickable-row" data-id="'+l.id+'">' +
                '<td>'+l.id+'</td><td>'+(l.requested_at||'—')+'</td><td>'+(l.request_method||'—')+'</td>' +
                '<td><span class="endpoint-chip">'+(l.request_url||'—')+'</span></td>' +
                '<td>'+statusBadge(l.status_code)+'</td><td>'+(l.processing_time_ms??'—')+'</td></tr>';
        }).join(''));
    }

    function openLogDetail(id) {
        $.get('{{ url('/portal/api-logs') }}/'+id, function(d){
            $('#logDetail').text(JSON.stringify(d, null, 2));
            $('#logModal').modal('show');
        });
    }

    function loadDashboard() {
        showLoader();
        $('#dashError').addClass('d-none');
        $.get('{{ route('admin.api-logs.dashboard') }}', filters()).done(function(d) {
            var o = d.overview, t = d.traffic, p = d.performance, e = d.errors, db = d.database;
            renderKpis(o);
            renderPerfStats(p);
            renderEndpointDetail(d.endpoint_detail, $('#fEndpoint').val());

            $('#rpmVal').text(t.requests_per_minute);
            $('#peakHour').text(t.peak_traffic_hour || '—');

            line('chartTraffic', t.requests_over_time.map(function(x){return x.label;}), [{
                label: 'Requests', data: t.requests_over_time.map(function(x){return x.count;}),
                borderColor: primaryColor, backgroundColor: 'rgba(85,110,230,.1)', fill: true, tension: .3
            }]);

            hBar('chartTopEndpoints', t.top_endpoints.map(function(x){return x.endpoint;}), t.top_endpoints.map(function(x){return x.count;}), selectEndpoint);

            donut('chartMethods', t.method_distribution.map(function(x){return x.method;}), t.method_distribution.map(function(x){return x.count;}), function(l){ $('#fMethod').val(l); applyFilters(); });

            donut('chartAuth', t.auth_distribution.map(function(x){return x.label;}), t.auth_distribution.map(function(x){return x.count;}), function(l){ $('#fAuth').val(l === 'Authenticated' ? '1' : '0'); applyFilters(); });

            line('chartPerfTrend', p.trend.map(function(x){return x.label;}), [
                { label: 'P50', data: p.trend.map(function(x){return x.p50_ms;}), borderColor: '#10b981', tension: .2 },
                { label: 'P90', data: p.trend.map(function(x){return x.p90_ms;}), borderColor: '#f59e0b', tension: .2 },
                { label: 'P95', data: p.trend.map(function(x){return x.p95_ms;}), borderColor: '#f97316', tension: .2 },
                { label: 'P99', data: p.trend.map(function(x){return x.p99_ms;}), borderColor: '#ef4444', tension: .2 }
            ]);

            destroyChart('chartHistogram');
            charts.chartHistogram = new Chart(document.getElementById('chartHistogram'), {
                type: 'bar',
                data: { labels: p.histogram.map(function(x){return x.label;}), datasets: [{ data: p.histogram.map(function(x){return x.count;}), backgroundColor: '#8b5cf6' }] },
                options: baseOptions({ plugins: { legend: { display: false } } })
            });

            hBar('chartSlowest', p.slowest_endpoints.map(function(x){return x.endpoint;}), p.slowest_endpoints.map(function(x){return x.p95_ms;}), selectEndpoint);

            $('#totalErrors').text(fmt(e.total_errors));
            $('#errSuccess').text(e.success_rate);
            $('#errRate').text(e.error_rate);
            $('#err4xx').text(fmt(e.client_errors));
            $('#err5xx').text(fmt(e.server_errors));
            renderRecentErrors(e.recent_errors);

            line('chartErrors', e.errors_over_time.map(function(x){return x.label;}), [{
                label: 'Errors', data: e.errors_over_time.map(function(x){return x.count;}), borderColor: '#ef4444', tension: .2
            }]);

            donut('chartStatus', e.status_code_distribution.map(function(x){return String(x.status_code);}), e.status_code_distribution.map(function(x){return x.count;}), function(l){
                setExactStatus(l);
                applyFilters();
            });

            hBar('chartErrEndpoints', e.top_endpoints_by_errors.map(function(x){return x.endpoint;}), e.top_endpoints_by_errors.map(function(x){return x.count;}), selectErrorEndpoint);

            $('#dbAvgCount').text(db.avg_query_count);
            $('#dbAvgTime').text(fmtMs(db.avg_query_time_ms));

            hBar('chartDbTime', db.db_time_by_endpoint.map(function(x){return x.endpoint;}), db.db_time_by_endpoint.map(function(x){return x.value;}), selectEndpoint);
            hBar('chartDbCount', db.query_count_by_endpoint.map(function(x){return x.endpoint;}), db.query_count_by_endpoint.map(function(x){return x.value;}), selectEndpoint);

            hideLoader();
        }).fail(function(xhr) {
            hideLoader();
            $('#dashError').removeClass('d-none').text((xhr.responseJSON && xhr.responseJSON.error) || 'Failed to load dashboard.');
        });
    }

    function statusBadge(code) {
        if (!code) return '—';
        var cls = code < 300 ? 'badge-2xx' : (code < 500 ? 'badge-4xx' : 'badge-5xx');
        return '<span class="badge-status '+cls+'">'+code+'</span>';
    }

    function loadLogs(page) {
        logsPage = page;
        showLogsLoader();
        $.get('{{ route('admin.api-logs.logs') }}', Object.assign({ page: page, per_page: 25 }, filters()))
            .done(function(r) {
                var rows = r.data || [];
                if (!rows.length) {
                    $('#logsBody').html('<tr><td colspan="8" class="text-center text-muted py-4">No logs match filters</td></tr>');
                } else {
                    $('#logsBody').html(rows.map(function(l) {
                        return '<tr class="clickable-row" data-id="'+l.id+'">' +
                            '<td>'+l.id+'</td><td>'+(l.requested_at||'—')+'</td><td>'+(l.request_method||'—')+'</td>' +
                            '<td><span class="endpoint-chip">'+(l.request_url||'—')+'</span></td>' +
                            '<td>'+statusBadge(l.status_code)+'</td><td>'+(l.processing_time_ms??'—')+'</td>' +
                            '<td>'+(l.db_query_count??'—')+'</td><td>'+(l.authenticated?'Yes':'No')+'</td></tr>';
                    }).join(''));
                }
                var m = r.meta || {};
                $('#logsMeta').text('Page '+m.current_page+' of '+m.last_page+' · '+m.total+' total');
                $('#logsPrev').prop('disabled', m.current_page <= 1);
                $('#logsNext').prop('disabled', m.current_page >= m.last_page);
            })
            .fail(function() {
                $('#logsBody').html('<tr><td colspan="8" class="text-center text-danger py-4">Failed to load logs</td></tr>');
            })
            .always(function() {
                hideLogsLoader();
            });
    }

    $('#btnApply').on('click', function(){ applyFilters(); });
    $('#btnReset').on('click', function(){
        $('#fFrom,#fTo,#fMethod,#fStatus,#fAuth,#fEndpoint').val('');
        $('#fInterval').val('hour');
        setStatusClass('');
        loadDashboard();
    });
    $('#clearEndpoint').on('click', function(){ $('#fEndpoint').val(''); applyFilters(); });
    $('#logsPrev').on('click', function(){ if (logsPage > 1) loadLogs(logsPage - 1); });
    $('#logsNext').on('click', function(){ loadLogs(logsPage + 1); });

    $('#statusChips').on('click', '.btn', function(){
        setStatusClass($(this).data('class') || '');
        applyFilters();
    });

    $('#fStatus').on('input', function(){
        if ($(this).val()) {
            $('#fStatusClass').val('');
            syncStatusChips();
        }
    });

    $('#btnViewErrorsLog, #btnOpenRecentInLog').on('click', function(){
        if (!$('#fStatus').val()) {
            setStatusClass('errors');
        }
        applyFilters();
        openLogsTab();
    });

    $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
        if ($(e.target).attr('href') === '#tabLogs') {
            loadLogs(1);
        }
    });

    $(document).on('click', '#logsBody tr[data-id], #recentErrorsBody tr[data-id]', function(){
        openLogDetail($(this).data('id'));
    });

    $(document).on('click', '.kpi-card[data-drill="errors"]', function(){
        setStatusClass('errors');
        applyFilters();
        openLogsTab();
    });
    $(document).on('click', '.kpi-card[data-drill="success"]', function(){
        setExactStatus('200');
        applyFilters();
    });

    syncStatusChips();
    loadDashboard();
});
</script>
@endsection
