{{--
    Rich-text (legacy) body editor for older articles that were written before the visual editor.
    CKEditor is only downloaded and started when "Rich-text (legacy)" is selected, so visual articles never load it.
--}}
<div id="blog-legacy-panel" class="card border mb-3">
    <div class="card-header py-2">
        <strong class="text-dark">Rich-text body (legacy)</strong>
        <small class="text-muted d-block">The Journal article page shows visual sections only. Switch to “Visual sections” above to rebuild this article there.</small>
    </div>
    <div class="card-body">
        <textarea id="editor" name="content" class="form-control" rows="10">{{ old('content', $blog->content) }}</textarea>
        @error('content')
            <div class="text-danger">{{ $message }}</div>
        @enderror
    </div>
</div>

@push('scripts')
<script>
(function () {
    const textarea = document.getElementById('editor');
    const form = document.getElementById('blogForm');
    if (!textarea || !form) return;

    const SCRIPT_URL = @json(asset('dashboard/assets/ckeditor5/ckeditor5.umd.js'));
    const STYLE_URL = @json(asset('dashboard/assets/ckeditor5/ckeditor5.css'));
    const UPLOAD_URL = @json(route('admin.blogs.upload-image'));
    const MAX_CONTENT_BYTES = 5 * 1024 * 1024;
    let editor = null;
    let loading = null;

    function legacyActive() {
        const checked = form.querySelector('input[name="content_mode"]:checked');
        return Boolean(checked && checked.value === 'legacy');
    }

    function loadCkeditor() {
        if (window.CKEDITOR) return Promise.resolve(window.CKEDITOR);
        if (loading) return loading;
        const style = document.createElement('link');
        style.rel = 'stylesheet';
        style.href = STYLE_URL;
        document.head.appendChild(style);
        loading = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = SCRIPT_URL;
            script.onload = () => resolve(window.CKEDITOR);
            script.onerror = () => reject(new Error('Could not load the rich-text editor.'));
            document.body.appendChild(script);
        });
        return loading;
    }

    function start() {
        if (editor) return;
        loadCkeditor().then((CK) => {
            if (editor) return;
            const {
                ClassicEditor, Autosave, Essentials, Paragraph, Autoformat, TextTransformation, Heading, Bold, Italic,
                Code, Link, AutoLink, ImageInline, ImageToolbar, ImageBlock, ImageInsertViaUrl, AutoImage, ImageResize,
                ImageUpload, ImageInsert, PictureEditing, ImageStyle, LinkImage, ImageCaption, ImageTextAlternative,
                CodeBlock, Table, TableToolbar, TableCaption, TableProperties, TableCellProperties, TableColumnResize,
                List, ListProperties, GeneralHtmlSupport, ShowBlocks, HtmlComment, HtmlEmbed, PasteFromOffice,
                SimpleUploadAdapter, Emoji, Mention,
            } = CK;

            // Same configuration the legacy editor always used, so existing rich-text articles keep their markup.
            return ClassicEditor.create(textarea, {
                licenseKey: 'GPL',
                placeholder: 'Type or paste your content here!',
                simpleUpload: {
                    uploadUrl: UPLOAD_URL,
                    withCredentials: true,
                    headers: {
                        'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                        Accept: 'application/json',
                    },
                },
                toolbar: {
                    items: [
                        'undo', 'redo', '|', 'showBlocks', '|', 'heading', '|',
                        'bold', 'italic', 'code', '|', 'emoji', 'link', 'insertImage',
                        'insertTable', 'codeBlock', 'htmlEmbed', '|', 'bulletedList', 'numberedList',
                    ],
                    shouldNotGroupWhenFull: true,
                },
                plugins: [
                    Autoformat, AutoImage, AutoLink, Autosave, Bold, Code, CodeBlock, Emoji,
                    Essentials, GeneralHtmlSupport, Heading, HtmlComment, HtmlEmbed, ImageBlock,
                    ImageCaption, ImageInline, ImageInsert, ImageInsertViaUrl, ImageResize,
                    ImageStyle, ImageTextAlternative, ImageToolbar, ImageUpload, Italic, Link,
                    LinkImage, List, ListProperties, Mention, Paragraph, PasteFromOffice,
                    PictureEditing, ShowBlocks, SimpleUploadAdapter, Table, TableCaption,
                    TableCellProperties, TableColumnResize, TableProperties, TableToolbar,
                    TextTransformation,
                ],
                heading: {
                    options: [
                        { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                        { model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_heading1' },
                        { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                        { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
                        { model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
                        { model: 'heading5', view: 'h5', title: 'Heading 5', class: 'ck-heading_heading5' },
                        { model: 'heading6', view: 'h6', title: 'Heading 6', class: 'ck-heading_heading6' },
                    ],
                },
                htmlSupport: {
                    allow: [{ name: /^.*$/, styles: true, attributes: true, classes: true }],
                },
                image: {
                    toolbar: [
                        'toggleImageCaption', 'imageTextAlternative', '|',
                        'imageStyle:inline', 'imageStyle:wrapText', 'imageStyle:breakText', '|',
                        'resizeImage',
                    ],
                },
                link: {
                    addTargetToExternalLinks: true,
                    defaultProtocol: 'https://',
                    decorators: {
                        toggleDownloadable: { mode: 'manual', label: 'Downloadable', attributes: { download: 'file' } },
                    },
                },
                list: { properties: { styles: true, startIndex: true, reversed: true } },
                mention: { feeds: [{ marker: '@', feed: [] }] },
                table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties'] },
            }).then((instance) => {
                editor = instance;
                editor.model.document.on('change:data', () => editor.updateSourceElement());
            });
        }).catch((error) => {
            console.error('Rich-text editor failed to start; the plain text box stays usable.', error);
        });
    }

    form.querySelectorAll('input[name="content_mode"]').forEach((radio) => radio.addEventListener('change', () => {
        if (legacyActive()) start();
    }));
    if (legacyActive()) start();

    // Registered before the visual editor's save handler, which skips the save when this blocks it.
    form.addEventListener('submit', (event) => {
        if (!legacyActive()) return;
        if (editor) editor.updateSourceElement();
        if (new Blob([textarea.value]).size > MAX_CONTENT_BYTES) {
            event.preventDefault();
            window.alert('The content is too large. Please insert images using the image button (they upload automatically) instead of pasting them inline.');
        }
    });
})();
</script>
@endpush
