@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light"></span> Product Types</h4>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Manage Product Types</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTypeModal">
                    <i class="bx bx-plus"></i> Add Product Type
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive text-nowrap">
                    <table id="productTypesTable" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Sort</th>
                                <th>Products</th>
                                <th>Active</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create Modal -->
        <div class="modal fade" id="createTypeModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content text-dark">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Product Type</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="createTypeErrors"></div>
                        <form id="createTypeForm">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name</label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Slug (lowercase, underscore)</label>
                                    <input type="text" name="slug" class="form-control" placeholder="e.g. ring, chain_belt_item" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Sort order</label>
                                    <input type="number" name="sort_order" class="form-control" value="0" min="0">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                                        <label class="form-check-label">Active</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="createTypeSubmit">Create</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Modal -->
        <div class="modal fade" id="editTypeModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content text-dark">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Product Type</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="editTypeErrors"></div>
                        <form id="editTypeForm">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="id" id="edit_type_id">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name</label>
                                    <input type="text" name="name" id="edit_type_name" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Slug</label>
                                    <input type="text" name="slug" id="edit_type_slug" class="form-control" required>
                                    <div class="form-text">
                                        Changing slug will also move the per-type prompt setting key in <code>settings</code>.
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Sort order</label>
                                    <input type="number" name="sort_order" id="edit_type_sort" class="form-control" min="0">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_type_active" value="1">
                                        <label class="form-check-label">Active</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="editTypeSubmit">Save</button>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            const showErrors = (containerId, errors) => {
                const $box = $(containerId);
                if (!errors) {
                    $box.addClass('d-none').html('');
                    return;
                }
                let html = '<ul class="mb-0">';
                Object.keys(errors).forEach((k) => {
                    (errors[k] || []).forEach((msg) => {
                        html += `<li>${msg}</li>`;
                    });
                });
                html += '</ul>';
                $box.removeClass('d-none').html(html);
            };

            const table = $('#productTypesTable').DataTable({
                processing: true,
                serverSide: true,
                order: [
                    [3, 'asc'],
                    [1, 'asc']
                ],
                ajax: "{{ route('admin.product-types.index') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'slug',
                        name: 'slug'
                    },
                    {
                        data: 'sort_order',
                        name: 'sort_order'
                    },
                    {
                        data: 'products_count',
                        name: 'products_count',
                        searchable: false
                    },
                    {
                        data: 'is_active',
                        name: 'is_active',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            $('#createTypeSubmit').on('click', function() {
                showErrors('#createTypeErrors', null);
                const payload = $('#createTypeForm').serialize();
                $.post("{{ route('admin.product-types.store') }}", payload)
                    .done(() => {
                        $('#createTypeModal').modal('hide');
                        $('#createTypeForm')[0].reset();
                        $('input[name="is_active"]', '#createTypeForm').prop('checked', true);
                        table.ajax.reload();
                    })
                    .fail((xhr) => {
                        showErrors('#createTypeErrors', xhr.responseJSON?.errors || {
                            general: [xhr.responseJSON?.message || 'Failed to create product type']
                        });
                    });
            });

            $(document).on('click', '.edit-type', function() {
                showErrors('#editTypeErrors', null);
                const $btn = $(this);
                $('#edit_type_id').val($btn.data('id'));
                $('#edit_type_name').val($btn.data('name'));
                $('#edit_type_slug').val($btn.data('slug'));
                $('#edit_type_sort').val($btn.data('sort_order'));
                $('#edit_type_active').prop('checked', Number($btn.data('is_active')) === 1);
                $('#editTypeModal').modal('show');
            });

            $('#editTypeSubmit').on('click', function() {
                showErrors('#editTypeErrors', null);
                const id = $('#edit_type_id').val();
                const payload = $('#editTypeForm').serialize();
                $.ajax({
                        url: "{{ url('/portal/product-types') }}/" + id,
                        type: 'POST',
                        data: payload
                    })
                    .done(() => {
                        $('#editTypeModal').modal('hide');
                        table.ajax.reload();
                    })
                    .fail((xhr) => {
                        showErrors('#editTypeErrors', xhr.responseJSON?.errors || {
                            general: [xhr.responseJSON?.message || 'Failed to update product type']
                        });
                    });
            });

            $(document).on('click', '.delete-type', function() {
                const id = $(this).data('id');
                if (!confirm('Delete this product type? Products will be kept, and their type will become empty.')) {
                    return;
                }
                $.ajax({
                        url: "{{ url('/portal/product-types') }}/" + id,
                        type: 'DELETE',
                        data: {
                            _token: "{{ csrf_token() }}"
                        }
                    })
                    .done(() => table.ajax.reload())
                    .fail((xhr) => {
                        alert(xhr.responseJSON?.message || 'Failed to delete product type');
                    });
            });

            $(document).on('click', '.toggle-active', function() {
                const id = $(this).data('id');
                $.post("{{ url('/portal/product-types') }}/" + id + "/toggle-active", {
                        _token: "{{ csrf_token() }}"
                    })
                    .done(() => table.ajax.reload(null, false))
                    .fail((xhr) => alert(xhr.responseJSON?.message || 'Failed to toggle'));
            });
        });
    </script>
@endsection

