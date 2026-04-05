@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-dark mb-0"><span class="text-muted fw-light">Settings /</span> Edit Credential</h4>
            <a href="{{ route('admin.credentials.index') }}" class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back"></i> Back
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.credentials.update', $credential) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @include('admin.pages.credentials.form', ['credential' => $credential, 'serviceOptions' => $serviceOptions])

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-save"></i> Save
                        </button>
                        <a href="{{ route('admin.credentials.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
    (function () {
        function updateCredentialServiceUI() {
            var select = document.getElementById('credential-service');
            if (!select) return;

            var service = (select.value || '').trim();
            var sections = document.querySelectorAll('.service-section');
            sections.forEach(function (el) {
                var match = el.getAttribute('data-service') === service;
                el.style.display = match ? 'block' : 'none';
                el.querySelectorAll('input, select, textarea').forEach(function (inp) {
                    inp.disabled = !match;
                });
            });

            var aiRow = document.getElementById('ai-model-name-row');
            if (aiRow) {
                var showAi = (service === 'openai' || service === 'gemini' || service === 'flux');
                aiRow.style.display = showAi ? 'block' : 'none';
                aiRow.querySelectorAll('input, select, textarea').forEach(function (inp) {
                    inp.disabled = !showAi;
                });
            }

            var empty = document.getElementById('service-empty');
            if (empty) {
                empty.classList.toggle('d-none', service !== '');
            }
        }

        document.addEventListener('change', function (e) {
            if (e.target && e.target.id === 'credential-service') {
                updateCredentialServiceUI();
            }
        });

        updateCredentialServiceUI();
    })();
</script>
@endsection

