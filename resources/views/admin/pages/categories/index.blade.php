@extends('admin.layouts.app')

@section('content')
    <div class="container-fluid">
        <h4 class="fw-bold py-3 mb-4 text-dark">Categories</h4>

        <p class="text-muted mb-3">
            Organize products in a tree (e.g. <strong>Jewellery</strong> → Ring, Necklace). Products should use a leaf category.
        </p>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Manage Categories</h5>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createCategoryModal">
                    <i class="mdi mdi-plus"></i> Add Category
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive text-nowrap">
                    <table id="categoriesTable" class="table table-striped table-bordered w-100">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Parent</th>
                                <th>Children</th>
                                <th>Sort</th>
                                <th>Products</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <div class="modal fade" id="createCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content text-dark">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Category</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="createCategoryErrors"></div>
                        <form id="createCategoryForm">
                            @csrf
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Name</label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Slug</label>
                                    <input type="text" name="slug" class="form-control" placeholder="e.g. jewellery, ring">
                                    <small class="text-muted">Leave blank to generate from name.</small>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Parent</label>
                                    <select name="parent_id" id="create_category_parent" class="form-control">
                                        @foreach ($parentOptions as $option)
                                            <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Sort order</label>
                                    <input type="number" name="sort_order" class="form-control" value="0" min="0">
                                </div>
                                <div class="form-group col-md-3 d-flex align-items-end">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="hidden" name="status" value="0">
                                        <input type="checkbox" class="custom-control-input" id="create_category_status" name="status" value="1" checked>
                                        <label class="custom-control-label" for="create_category_status">Active</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="createCategorySubmit">Create</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="editCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content text-dark">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Category</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="editCategoryErrors"></div>
                        <form id="editCategoryForm">
                            @csrf
                            <input type="hidden" name="id" id="edit_category_id">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Name</label>
                                    <input type="text" name="name" id="edit_category_name" class="form-control" required>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Slug</label>
                                    <input type="text" name="slug" id="edit_category_slug" class="form-control">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Parent</label>
                                    <select name="parent_id" id="edit_category_parent" class="form-control"></select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Sort order</label>
                                    <input type="number" name="sort_order" id="edit_category_sort" class="form-control" min="0">
                                </div>
                                <div class="form-group col-md-3 d-flex align-items-end">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="hidden" name="status" value="0">
                                        <input type="checkbox" class="custom-control-input" id="edit_category_status" name="status" value="1">
                                        <label class="custom-control-label" for="edit_category_status">Active</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="editCategorySubmit">Save</button>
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
                    (errors[k] || []).forEach((msg) => { html += '<li>' + msg + '</li>'; });
                });
                html += '</ul>';
                $box.removeClass('d-none').html(html);
            };

            const fillParentSelect = ($select, options, selectedId) => {
                $select.empty();
                options.forEach((opt) => {
                    const val = opt.id === '' || opt.id === null ? '' : String(opt.id);
                    const $opt = $('<option></option>').val(val).text(opt.label);
                    if (String(selectedId || '') === val) {
                        $opt.prop('selected', true);
                    }
                    $select.append($opt);
                });
            };

            const loadParentOptions = (excludeId, $select, selectedId) => {
                $.get("{{ route('admin.categories.parent-options') }}", { exclude_id: excludeId || '' })
                    .done((res) => {
                        if (res.success && res.data && res.data.options) {
                            fillParentSelect($select, res.data.options, selectedId);
                        }
                    });
            };

            const table = $('#categoriesTable').DataTable({
                processing: true,
                serverSide: true,
                order: [[5, 'asc'], [1, 'asc']],
                ajax: "{{ route('admin.categories.index') }}",
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'name', name: 'name' },
                    { data: 'slug', name: 'slug' },
                    { data: 'parent_name', name: 'parent.name', orderable: false },
                    { data: 'children_count', name: 'children_count', searchable: false },
                    { data: 'sort_order', name: 'sort_order' },
                    { data: 'products_count', name: 'products_count', searchable: false },
                    { data: 'status', name: 'status', orderable: false, searchable: false },
                    { data: 'action', name: 'action', orderable: false, searchable: false },
                ]
            });

            $('#createCategorySubmit').on('click', function() {
                showErrors('#createCategoryErrors', null);
                $.post("{{ route('admin.categories.store') }}", $('#createCategoryForm').serialize())
                    .done(() => {
                        $('#createCategoryModal').modal('hide');
                        $('#createCategoryForm')[0].reset();
                        $('#create_category_status').prop('checked', true);
                        table.ajax.reload();
                    })
                    .fail((xhr) => showErrors('#createCategoryErrors', xhr.responseJSON?.errors || {
                        general: [xhr.responseJSON?.message || 'Failed to create category']
                    }));
            });

            $(document).on('click', '.edit-category', function() {
                showErrors('#editCategoryErrors', null);
                const $btn = $(this);
                const id = $btn.data('id');
                $('#edit_category_id').val(id);
                $('#edit_category_name').val($btn.data('name'));
                $('#edit_category_slug').val($btn.data('slug'));
                $('#edit_category_sort').val($btn.data('sort_order'));
                $('#edit_category_status').prop('checked', Number($btn.data('status')) === 1);
                loadParentOptions(id, $('#edit_category_parent'), $btn.data('parent_id') || '');
                $('#editCategoryModal').modal('show');
            });

            $('#editCategorySubmit').on('click', function() {
                showErrors('#editCategoryErrors', null);
                const id = $('#edit_category_id').val();
                $.ajax({
                    url: "{{ url('/admin/categories') }}/" + id,
                    type: 'POST',
                    data: $('#editCategoryForm').serialize()
                })
                    .done(() => {
                        $('#editCategoryModal').modal('hide');
                        table.ajax.reload();
                    })
                    .fail((xhr) => showErrors('#editCategoryErrors', xhr.responseJSON?.errors || {
                        general: [xhr.responseJSON?.message || 'Failed to update category']
                    }));
            });

            $(document).on('click', '.delete-category', function() {
                if (!confirm('Delete this category? Child categories will also be removed.')) {
                    return;
                }
                const id = $(this).data('id');
                $.ajax({
                    url: "{{ url('/admin/categories') }}/" + id,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" }
                })
                    .done(() => table.ajax.reload())
                    .fail((xhr) => alert(xhr.responseJSON?.message || 'Failed to delete category'));
            });

            $(document).on('click', '.toggle-active', function() {
                const id = $(this).data('id');
                $.post("{{ url('/admin/categories') }}/" + id + "/toggle-active", {
                    _token: "{{ csrf_token() }}"
                })
                    .done(() => table.ajax.reload(null, false))
                    .fail((xhr) => alert(xhr.responseJSON?.message || 'Failed to toggle status'));
            });
        });
    </script>
@endsection
