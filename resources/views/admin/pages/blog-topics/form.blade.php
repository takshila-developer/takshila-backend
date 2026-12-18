@extends('admin.layouts.app')
  
@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">{{ $topic->exists ? 'Edit Blog Topic' : 'Create Blog Topic' }}</h4>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Unable to save the topic:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <form action="{{ $topic->exists ? route('admin.blog-topics.update', $topic) : route('admin.blog-topics.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if ($topic->exists)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label class="form-label" for="title">Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" value="{{ old('title', $topic->title) }}" required maxlength="255">
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="cover_image">Cover Image @unless ($topic->exists)<span class="text-danger">*</span>@endunless</label>
                        @if ($coverImageUrl)
                            <div class="mb-2"><img src="{{ $coverImageUrl }}" alt="Current topic cover" class="img-thumbnail" style="max-width: 240px;"></div>
                        @endif
                        <input type="file" id="cover_image" name="cover_image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="text-muted">{{ $topic->exists ? 'Leave empty to keep the current cover image.' : 'Required. ' }}Maximum file size: 2 MB.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4" maxlength="5000">{{ old('description', $topic->description) }}</textarea>
                        <small class="text-muted">Shown on the journal topic card and topic page.</small>
                    </div>

                    <div class="form-check mb-4">
                        <input type="hidden" name="coming_soon" value="0">
                        <input type="checkbox" id="coming_soon" name="coming_soon" value="1" class="form-check-input" @checked(old('coming_soon', $topic->coming_soon))>
                        <label class="form-check-label" for="coming_soon">Mark topic as coming soon</label>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1">FAQs</h5>
                                <small class="text-muted">FAQs are returned in order and numbered in the topic API response.</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="add-faq">Add FAQ</button>
                        </div>
                    </div>
                    <div id="faq-list">
                        @forelse (old('faqs', $topic->faqs ?? []) as $index => $faq)
                            <div class="faq-row border rounded p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="faq-number">FAQ</strong>
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-faq">Remove</button>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Question</label>
                                    <input type="text" class="form-control faq-question" name="faqs[{{ $index }}][question]" value="{{ $faq['question'] ?? '' }}" maxlength="500">
                                </div>
                                <div>
                                    <label class="form-label">Answer</label>
                                    <textarea class="form-control faq-answer" name="faqs[{{ $index }}][answer]" rows="3" maxlength="5000">{{ $faq['answer'] ?? '' }}</textarea>
                                </div>
                                <div class="mt-2">
                                    <label class="form-label">Linked blog <small class="text-muted">(optional, shows "Read the full answer in …")</small></label>
                                    <select class="form-control faq-blog" name="faqs[{{ $index }}][blog_id]">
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
                    <template id="faq-blog-options">
                        <option value="">— None —</option>
                        @foreach ($blogOptions as $blogOption)
                            <option value="{{ $blogOption->id }}">{{ $blogOption->title }}{{ $blogOption->is_published ? '' : ' (draft)' }}</option>
                        @endforeach
                    </template>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">{{ $topic->exists ? 'Update Topic' : 'Save Topic' }}</button>
                        <a href="{{ route('admin.blog-topics.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const list = document.getElementById('faq-list');

            function reindexFaqs() {
                list.querySelectorAll('.faq-row').forEach((row, index) => {
                    row.querySelector('.faq-number').textContent = 'FAQ ' + (index + 1);
                    row.querySelector('.faq-question').name = 'faqs[' + index + '][question]';
                    row.querySelector('.faq-answer').name = 'faqs[' + index + '][answer]';
                    row.querySelector('.faq-blog').name = 'faqs[' + index + '][blog_id]';
                });
            }

            document.getElementById('add-faq').addEventListener('click', function () {
                const row = document.createElement('div');
                row.className = 'faq-row border rounded p-3 mb-3';
                row.innerHTML = '<div class="d-flex justify-content-between align-items-center mb-2"><strong class="faq-number"></strong><button type="button" class="btn btn-sm btn-outline-danger remove-faq">Remove</button></div>' +
                    '<div class="mb-2"><label class="form-label">Question</label><input type="text" class="form-control faq-question" maxlength="500"></div>' +
                    '<div><label class="form-label">Answer</label><textarea class="form-control faq-answer" rows="3" maxlength="5000"></textarea></div>' +
                    '<div class="mt-2"><label class="form-label">Linked blog <small class="text-muted">(optional, shows "Read the full answer in …")</small></label><select class="form-control faq-blog"></select></div>';
                row.querySelector('.faq-blog').appendChild(
                    document.getElementById('faq-blog-options').content.cloneNode(true)
                );
                list.appendChild(row);
                reindexFaqs();
            });

            list.addEventListener('click', function (event) {
                if (event.target.closest('.remove-faq')) {
                    event.target.closest('.faq-row').remove();
                    reindexFaqs();
                }
            });

            reindexFaqs();
        })();
    </script>
@endpush
