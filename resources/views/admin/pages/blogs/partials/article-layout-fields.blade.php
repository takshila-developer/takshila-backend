@php
    $sources = old('sources', $blog->sources ?? []);
    $sources = is_array($sources) ? $sources : [];
    $nextSourceIndex = $sources === [] ? 0 : max(array_map('intval', array_keys($sources))) + 1;
@endphp

<div class="card border mb-3">
    <div class="card-header py-2">
        <strong class="text-dark">Sources</strong>
        <small class="text-muted d-block">Add reference titles and their destination links.</small>
    </div>
    <div class="card-body">
        <div id="blog-sources-list" data-next-index="{{ $nextSourceIndex }}">
            @forelse ($sources as $index => $source)
                @if (is_array($source))
                    <div class="border rounded p-3 mb-2" data-source-row>
                        <div class="row align-items-end">
                            <div class="col-md-5 mb-2">
                                <label class="form-label">Title</label>
                                <input type="text" name="sources[{{ $index }}][title]" class="form-control" maxlength="500" value="{{ $source['title'] ?? '' }}">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Href</label>
                                <input type="text" name="sources[{{ $index }}][href]" class="form-control" maxlength="2048" placeholder="https://example.com/reference" value="{{ $source['href'] ?? '' }}">
                            </div>
                            <div class="col-md-1 mb-2">
                                <button type="button" class="btn btn-outline-danger" data-remove-source aria-label="Remove source">&times;</button>
                            </div>
                        </div>
                    </div>
                @endif
            @empty
                <p class="text-muted small" data-empty-sources>No sources added yet.</p>
            @endforelse
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="blog-add-source">Add source</button>
    </div>
</div>

<div class="card border mb-3">
    <div class="card-header py-2">
        <strong class="text-dark">Citation</strong>
    </div>
    <div class="card-body">
        <label class="form-label" for="blog-citation-text">Citation text</label>
        <textarea id="blog-citation-text" name="citation_text" class="form-control" rows="3" maxlength="3000">{{ old('citation_text', $blog->citation_text) }}</textarea>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const list = document.getElementById('blog-sources-list');
    const addButton = document.getElementById('blog-add-source');
    if (!list || !addButton) return;

    let nextIndex = Number(list.dataset.nextIndex) || 0;
    list.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-source]');
        if (removeButton) {
            removeButton.closest('[data-source-row]').remove();
            if (!list.querySelector('[data-source-row]')) {
                const emptyMessage = document.createElement('p');
                emptyMessage.className = 'text-muted small';
                emptyMessage.dataset.emptySources = '';
                emptyMessage.textContent = 'No sources added yet.';
                list.appendChild(emptyMessage);
            }
        }
    });

    addButton.addEventListener('click', function () {
        const emptyMessage = list.querySelector('[data-empty-sources]');
        if (emptyMessage) emptyMessage.remove();

        const row = document.createElement('div');
        row.className = 'border rounded p-3 mb-2';
        row.dataset.sourceRow = '';

        const rowContent = document.createElement('div');
        rowContent.className = 'row align-items-end';
        row.appendChild(rowContent);

        const titleColumn = document.createElement('div');
        titleColumn.className = 'col-md-5 mb-2';
        const titleLabel = document.createElement('label');
        titleLabel.className = 'form-label';
        titleLabel.textContent = 'Title';
        const titleInput = document.createElement('input');
        titleInput.type = 'text';
        titleInput.name = `sources[${nextIndex}][title]`;
        titleInput.className = 'form-control';
        titleInput.maxLength = 500;
        titleColumn.append(titleLabel, titleInput);

        const hrefColumn = document.createElement('div');
        hrefColumn.className = 'col-md-6 mb-2';
        const hrefLabel = document.createElement('label');
        hrefLabel.className = 'form-label';
        hrefLabel.textContent = 'Href';
        const hrefInput = document.createElement('input');
        hrefInput.type = 'text';
        hrefInput.name = `sources[${nextIndex}][href]`;
        hrefInput.className = 'form-control';
        hrefInput.maxLength = 2048;
        hrefInput.placeholder = 'https://example.com/reference';
        hrefColumn.append(hrefLabel, hrefInput);

        const removeColumn = document.createElement('div');
        removeColumn.className = 'col-md-1 mb-2';
        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'btn btn-outline-danger';
        removeButton.dataset.removeSource = '';
        removeButton.setAttribute('aria-label', 'Remove source');
        removeButton.textContent = '×';
        removeColumn.appendChild(removeButton);

        rowContent.append(titleColumn, hrefColumn, removeColumn);
        list.appendChild(row);
        nextIndex++;
    });
});
</script>
@endpush
