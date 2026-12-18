@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light"></span> All Blogs</h4>
        <!-- Action Buttons -->
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div>
                @can('blogs.create')
                <a href="{{ route('admin.blogs.create') }}" class="btn btn-primary">
                    <i class="mdi mdi-plus"></i> Create Blog
                </a>
                @endcan
            </div>
        </div>
        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Unable to save journal FAQs:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1">Journal FAQs</h5>
                    <small class="text-muted">These FAQs appear on the main Journal page at the bottom and are separate from blog FAQs.</small>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="add-journal-faq">Add FAQ</button>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.blogs.faqs.update') }}" method="POST">
                    @csrf
                    <div id="journal-faq-list">
                        @forelse (old('faqs', $faqs) as $index => $faq)
                            <div class="journal-faq-row border rounded p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="journal-faq-number">FAQ {{ $index + 1 }}</strong>
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-journal-faq">Remove</button>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Question</label>
                                    <input type="text" class="form-control journal-faq-question" name="faqs[{{ $index }}][question]" value="{{ $faq['question'] ?? '' }}" maxlength="500">
                                </div>
                                <div>
                                    <label class="form-label">Answer</label>
                                    <textarea class="form-control journal-faq-answer" name="faqs[{{ $index }}][answer]" rows="3" maxlength="5000">{{ $faq['answer'] ?? '' }}</textarea>
                                </div>
                                <div class="mt-2">
                                    <label class="form-label">Linked blog <small class="text-muted">(optional, shows "Read the full answer in …")</small></label>
                                    <select class="form-control journal-faq-blog" name="faqs[{{ $index }}][blog_id]">
                                        <option value="">— None —</option>
                                        @foreach ($blogOptions as $blogOption)
                                            <option value="{{ $blogOption->id }}" @selected((string) ($faq['blog_id'] ?? '') === (string) $blogOption->id)>
                                                {{ $blogOption->title }}{{ $blogOption->is_published ? '' : ' (draft)' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @empty
                        @endforelse
                    </div>
                    <template id="journal-faq-blog-options">
                        <option value="">— None —</option>
                        @foreach ($blogOptions as $blogOption)
                            <option value="{{ $blogOption->id }}">{{ $blogOption->title }}{{ $blogOption->is_published ? '' : ' (draft)' }}</option>
                        @endforeach
                    </template>
                    <button type="submit" class="btn btn-primary">Save Journal FAQs</button>
                </form>
            </div>
        </div>

        <div class="card">
            <h5 class="card-header">Blogs</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="blogsTable" class="table table-striped table-bordered nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Thumbnail</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Slug</th>
                            <th>Status</th>
                            <th>Published At</th>
                            <th>Created At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            const faqList = document.getElementById('journal-faq-list');

            function reindexJournalFaqs() {
                faqList.querySelectorAll('.journal-faq-row').forEach((row, index) => {
                    row.querySelector('.journal-faq-number').textContent = 'FAQ ' + (index + 1);
                    row.querySelector('.journal-faq-question').name = 'faqs[' + index + '][question]';
                    row.querySelector('.journal-faq-answer').name = 'faqs[' + index + '][answer]';
                    row.querySelector('.journal-faq-blog').name = 'faqs[' + index + '][blog_id]';
                });
            }

            document.getElementById('add-journal-faq').addEventListener('click', function () {
                const row = document.createElement('div');
                row.className = 'journal-faq-row border rounded p-3 mb-3';
                row.innerHTML = '<div class="d-flex justify-content-between align-items-center mb-2"><strong class="journal-faq-number"></strong><button type="button" class="btn btn-sm btn-outline-danger remove-journal-faq">Remove</button></div>' +
                    '<div class="mb-2"><label class="form-label">Question</label><input type="text" class="form-control journal-faq-question" maxlength="500"></div>' +
                    '<div><label class="form-label">Answer</label><textarea class="form-control journal-faq-answer" rows="3" maxlength="5000"></textarea></div>' +
                    '<div class="mt-2"><label class="form-label">Linked blog <small class="text-muted">(optional, shows "Read the full answer in …")</small></label><select class="form-control journal-faq-blog"></select></div>';
                row.querySelector('.journal-faq-blog').appendChild(
                    document.getElementById('journal-faq-blog-options').content.cloneNode(true)
                );
                faqList.appendChild(row);
                reindexJournalFaqs();
            });

            faqList.addEventListener('click', function (event) {
                if (event.target.closest('.remove-journal-faq')) {
                    event.target.closest('.journal-faq-row').remove();
                    reindexJournalFaqs();
                }
            });

            reindexJournalFaqs();

            var table = $('#blogsTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                order: [
                    [0, 'desc']
                ], // Order by ID descending (latest first)
                ajax: "{{ url('/portal/blogs') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'thumbnail',
                        name: 'thumbnail',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'title',
                        name: 'title'
                    },
                    {
                        data: 'author_name',
                        name: 'author_name'
                    },
                    {
                        data: 'slug',
                        name: 'slug'
                    },
                    {
                        data: 'is_published',
                        name: 'is_published',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'published_at',
                        name: 'published_at'
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            // Toggle Published Status
            $(document).on('click', '.toggle-published', function() {
                let button = $(this);
                let blogId = button.data('id');

                $.post("{{ url('/portal/blogs/toggle-published') }}", {
                    id: blogId,
                    _token: "{{ csrf_token() }}"
                }, function(response) {
                    table.ajax.reload();
                });
            });

            // Delete Blog
            $(document).on('click', '.delete-blog', function() {
                let blogId = $(this).data('id');
                if (confirm("Are you sure you want to delete this blog?")) {
                    $.ajax({
                        url: "{{ url('/portal/blogs') }}/" + blogId,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function() {
                            table.ajax.reload();
                            toastr.success('Blog deleted successfully!');
                        },
                        error: function() {
                            toastr.error('Error deleting blog. Please try again.');
                        }
                    });
                }
            });
        });
    </script>
@endsection

