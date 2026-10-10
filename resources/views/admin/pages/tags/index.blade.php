@extends('admin.layouts.app')

@section('content')
    <div class="container-fluid">
        <h4 class="fw-bold py-3 mb-4 text-dark">Platform Tags</h4>

        <p class="text-muted mb-3">
            Create reusable tags (e.g. <strong>Vintage</strong>, <strong>Gold</strong>, <strong>Round Cut</strong>). Only tags with category set to <strong>Platform</strong> appear on a product's details page for assignment.
        </p>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Manage Tags</h5>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createTagModal">
                    <i class="mdi mdi-plus"></i> Add Tag
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive text-nowrap">
                    <table id="tagsTable" class="table table-striped table-bordered w-100">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Category</th>
                                <th>Products</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <datalist id="tagCategoryOptions">
            @foreach ($existingCategories as $category)
                <option value="{{ $category }}"></option>
            @endforeach
        </datalist>

        <div class="modal fade" id="createTagModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content text-dark">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Tag</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="createTagErrors"></div>
                        <form id="createTagForm">
                            @csrf
                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Slug</label>
                                <input type="text" name="slug" class="form-control" placeholder="e.g. vintage, gold">
                                <small class="text-muted">Leave blank to generate from name.</small>
                            </div>
                            <div class="form-group">
                                <label>Category <span class="text-muted">(optional grouping, e.g. style, metal, stone)</span></label>
                                <input type="text" name="category" class="form-control" list="tagCategoryOptions">
                                <small class="text-muted">Set this to <strong>Platform</strong> to make the tag selectable on a product's details page.</small>
                            </div>
                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" class="custom-control-input" id="create_tag_status" name="is_active" value="1" checked>
                                    <label class="custom-control-label" for="create_tag_status">Active</label>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="createTagSubmit">Create</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="editTagModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content text-dark">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Tag</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="editTagErrors"></div>
                        <form id="editTagForm">
                            @csrf
                            <input type="hidden" name="id" id="edit_tag_id">
                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" name="name" id="edit_tag_name" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Slug</label>
                                <input type="text" name="slug" id="edit_tag_slug" class="form-control">
                            </div>
                            <div class="form-group">
                                <label>Category <span class="text-muted">(optional grouping, e.g. style, metal, stone)</span></label>
                                <input type="text" name="category" id="edit_tag_category" class="form-control" list="tagCategoryOptions">
                                <small class="text-muted">Set this to <strong>Platform</strong> to make the tag selectable on a product's details page.</small>
                            </div>
                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" class="custom-control-input" id="edit_tag_status" name="is_active" value="1">
                                    <label class="custom-control-label" for="edit_tag_status">Active</label>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="editTagSubmit">Save</button>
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

            const table = $('#tagsTable').DataTable({
                processing: true,
                serverSide: true,
                order: [[3, 'asc'], [1, 'asc']],
                ajax: "{{ route('admin.tags.index') }}",
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'name', name: 'name' },
                    { data: 'slug', name: 'slug' },
                    { data: 'category_label', name: 'category', orderable: false },
                    { data: 'products_count', name: 'products_count', searchable: false },
                    { data: 'status', name: 'status', orderable: false, searchable: false },
                    { data: 'action', name: 'action', orderable: false, searchable: false },
                ]
            });

            $('#createTagSubmit').on('click', function() {
                showErrors('#createTagErrors', null);
                $.post("{{ route('admin.tags.store') }}", $('#createTagForm').serialize())
                    .done(() => {
                        $('#createTagModal').modal('hide');
                        $('#createTagForm')[0].reset();
                        $('#create_tag_status').prop('checked', true);
                        table.ajax.reload();
                    })
                    .fail((xhr) => showErrors('#createTagErrors', xhr.responseJSON?.errors || {
                        general: [xhr.responseJSON?.message || 'Failed to create tag']
                    }));
            });

            $(document).on('click', '.edit-tag', function() {
                showErrors('#editTagErrors', null);
                const $btn = $(this);
                $('#edit_tag_id').val($btn.data('id'));
                $('#edit_tag_name').val($btn.data('name'));
                $('#edit_tag_slug').val($btn.data('slug'));
                $('#edit_tag_category').val($btn.data('category'));
                $('#edit_tag_status').prop('checked', Number($btn.data('status')) === 1);
                $('#editTagModal').modal('show');
            });

            $('#editTagSubmit').on('click', function() {
                showErrors('#editTagErrors', null);
                const id = $('#edit_tag_id').val();
                $.ajax({
                    url: "{{ url('/portal/tags') }}/" + id,
                    type: 'PUT',
                    data: $('#editTagForm').serialize(),
                })
                    .done(() => {
                        $('#editTagModal').modal('hide');
                        table.ajax.reload();
                    })
                    .fail((xhr) => showErrors('#editTagErrors', xhr.responseJSON?.errors || {
                        general: [xhr.responseJSON?.message || 'Failed to update tag']
                    }));
            });

            $(document).on('click', '.delete-tag', function() {
                if (!confirm('Delete this tag? It will be removed from any products using it.')) {
                    return;
                }
                const id = $(this).data('id');
                $.ajax({
                    url: "{{ url('/portal/tags') }}/" + id,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" }
                })
                    .done(() => table.ajax.reload())
                    .fail((xhr) => alert(xhr.responseJSON?.message || 'Failed to delete tag'));
            });

            $(document).on('click', '.toggle-active', function() {
                const id = $(this).data('id');
                $.post("{{ url('/portal/tags') }}/" + id + "/toggle-active", {
                    _token: "{{ csrf_token() }}"
                })
                    .done(() => table.ajax.reload(null, false))
                    .fail((xhr) => alert(xhr.responseJSON?.message || 'Failed to toggle status'));
            });
        });
    </script>
@endsection
