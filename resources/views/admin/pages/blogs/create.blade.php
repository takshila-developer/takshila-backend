@extends('admin.layouts.app')
@php
    // New articles start in the visual editor: the Journal article page only renders structured sections.
    $contentMode = old('content_mode', 'cms');
    $contentMode = in_array($contentMode, ['cms', 'legacy'], true) ? $contentMode : 'cms';
@endphp
@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light"></span>Create Blog</h4>

        <!-- Basic Layout & Basic with Icons -->
        <div class="row">
            <!-- Basic Layout -->
            <div class="col-12">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger" role="alert">
                        {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <strong>Unable to save the blog:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="card mb-4">
                    <div class="card-body">
                        <form id="blogForm" action="{{ route('admin.blogs.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf

                            @include('admin.pages.blogs.partials.cms-builder', [
                                'initialSections' => old('sections', $blog->sections ?? []),
                                'contentMode' => $contentMode,
                            ])

                            @include('admin.pages.blogs.partials.left-cta-section', ['blog' => $blog])

                            <div class="mb-3">
                                <label class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" value="{{ old('title') }}">
                                @error('title')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="4" maxlength="5000" placeholder="Short description shown below the blog title">{{ old('description') }}</textarea>
                                @error('description')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="topic_id">Topic</label>
                                <select name="topic_id" id="topic_id" class="form-select">
                                    <option value="">No topic</option>
                                    @foreach ($topics as $topic)
                                        <option value="{{ $topic->id }}" {{ (string) old('topic_id') === (string) $topic->id ? 'selected' : '' }}>
                                            {{ $topic->title }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('topic_id')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Manage topics from the Blog Topics page.</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Author Name</label>
                                <input type="text" name="author_name" class="form-control" value="{{ old('author_name') }}" maxlength="255">
                                @error('author_name')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            @include('admin.pages.blogs.partials.author-fields', [
                                'blog' => $blog,
                                'authorImageUrl' => $authorImageUrl,
                            ])

                            <div class="card border mb-3">
                                <div class="card-header py-2">
                                    <strong class="text-dark">SEO</strong>
                                    <small class="text-muted d-block">Optional. Leave blank to use defaults from the blog title/URL.</small>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Meta Title</label>
                                        <input type="text" name="meta_title" class="form-control" value="{{ old('meta_title') }}" maxlength="255" placeholder="Custom title tag for Google">
                                        @error('meta_title')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Meta Description</label>
                                        <textarea name="meta_description" class="form-control" rows="3" maxlength="500" placeholder="Short summary for search results (max 500 chars)">{{ old('meta_description') }}</textarea>
                                        @error('meta_description')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Read Time</label>
                                        <input type="text" name="read_time" class="form-control" value="{{ old('read_time') }}" maxlength="50" placeholder="e.g. 7 min read">
                                        <small class="text-muted">Optional. Leave blank to calculate from the blog content.</small>
                                        @error('read_time')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label">Canonical URL</label>
                                        <input type="url" name="canonical_url" class="form-control" value="{{ old('canonical_url') }}" maxlength="500" placeholder="https://takshila.co/blogs/your-post-slug">
                                        <small class="text-muted">Leave blank to use https://takshila.co/blogs/{slug}</small>
                                        @error('canonical_url')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            @include('admin.pages.blogs.partials.article-layout-fields', ['blog' => $blog])

                            <div id="blog-legacy-panel">
                            <div class="mb-3">
                                <label class="form-label">Content <span class="text-danger">*</span></label>
                                <textarea id="editor" name="content" class="form-control" rows="10">{{ old('content') }}</textarea>
                                @error('content')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror

                                  <!--   <div id="snow-editor" style="height: 300px;">
                                        <h3><span class="ql-size-large">Hello World!</span></h3>
                                        <p><br></p>
                                        <h3>This is an simple editable area.</h3>
                                  </div> -->

                            </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Thumbnail</label>
                                <input type="file" name="thumbnail" class="form-control" accept="image/*">
                                @error('thumbnail')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Max size: 2MB. Allowed formats: JPEG, PNG, JPG, GIF</small>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="is_published" value="1" class="form-check-input" id="is_published" {{ old('is_published') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_published">
                                        Publish Blog
                                    </label>
                                </div>
                            </div>

                            <div class="mb-3" id="published_at_container" style="display: none;">
                                <label class="form-label">Published At</label>
                                <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at') }}">
                                @error('published_at')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row mt-4">
                                <div class="col-sm-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="mdi mdi-content-save me-1"></i> Save Blog
                                    </button>
                                    <a href="{{ route('admin.blogs.index') }}" class="btn btn-outline-secondary ms-2">
                                        <i class="mdi mdi-arrow-left me-1"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('styles')
<link rel="stylesheet"
      href="{{ asset('dashboard/assets/ckeditor5/ckeditor5.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('dashboard/assets/ckeditor5/ckeditor5.umd.js') }}"></script>
		<!-- <script src="https://cdn.ckeditor.com/ckeditor5-premium-features/48.3.0/ckeditor5-premium-features.umd.js" crossorigin></script> -->
		<!-- <script src="https://cdn.ckbox.io/ckbox/2.12.0/ckbox.js" crossorigin></script> -->
<script >
            /**
 * This configuration was generated using the CKEditor 5 Builder. You can modify it anytime using this link:
 * https://ckeditor.com/ckeditor-5/builder/?redirect=portal#installation/NoFgNARAzAdAjDATBScQAYoDYCc7MCsIUcAHAQOxQWm5bqIGkgg1xEFZSlyKkoQApgDsU6MMDhhxM6WDgBdSHlIBjRAEMQEBUA==
 */

const {
	ClassicEditor,
	Autosave,
	Essentials,
	Paragraph,
	Autoformat,
	TextTransformation,
	Heading,
	Bold,
	Italic,
	Code,
	Link,
	AutoLink,
	ImageInline,
	ImageToolbar,
	ImageBlock,
	ImageInsertViaUrl,
	AutoImage,
	ImageResize,
	// CKBoxImageEdit,
	// CKBox,
	// CloudServices,
	ImageUpload,
	ImageInsert,
	PictureEditing,
	ImageStyle,
	LinkImage,
	ImageCaption,
	ImageTextAlternative,
	CodeBlock,
	Table,
	TableToolbar,
	TableCaption,
	TableProperties,
	TableCellProperties,
	TableColumnResize,
	List,
	ListProperties,
	GeneralHtmlSupport,
	ShowBlocks,
	HtmlComment,
	HtmlEmbed,
	PasteFromOffice,
	SimpleUploadAdapter,
	Emoji,
	Mention
} = window.CKEDITOR;


const editorConfig = {

		placeholder: 'Type or paste your content here!',

	// Upload inserted/pasted images to the server (S3 + local fallback) instead of
	// embedding them as base64 in the content. Keeps the POST body small and avoids 413s.
	simpleUpload: {
		uploadUrl: '{{ route('admin.blogs.upload-image') }}',
		withCredentials: true,
		headers: {
			'X-CSRF-TOKEN': '{{ csrf_token() }}',
			'Accept': 'application/json'
		}
	},

	toolbar: {
		items: [
			'undo',
			'redo',
			'|',
			// 'sourceEditingEnhanced',
			'showBlocks',
			'|',
			'heading',
			'|',
			'bold',
			'italic',
			'code',
			'|',
			'emoji',
			'link',
			'insertImage',
			// 'ckbox',
			'insertTable',
			'codeBlock',
			'htmlEmbed',
			'|',
			'bulletedList',
			'numberedList'
		],
		shouldNotGroupWhenFull: true
	},
	plugins: [
		Autoformat,
		AutoImage,
		AutoLink,
		Autosave,
		Bold,
		// CKBox,
		// CKBoxImageEdit,
		// CloudServices,
		Code,
		CodeBlock,
		Emoji,
		Essentials,
		GeneralHtmlSupport,
		Heading,
		HtmlComment,
		HtmlEmbed,
		ImageBlock,
		ImageCaption,
		ImageInline,
		ImageInsert,
		ImageInsertViaUrl,
		ImageResize,
		ImageStyle,
		ImageTextAlternative,
		ImageToolbar,
		ImageUpload,
		Italic,
		Link,
		LinkImage,
		List,
		ListProperties,
		Mention,
		Paragraph,
		PasteFromOffice,
		// PasteFromOfficeEnhanced,
		PictureEditing,
		ShowBlocks,
		SimpleUploadAdapter,
		// SourceEditingEnhanced,
		Table,
		TableCaption,
		TableCellProperties,
		TableColumnResize,
		TableProperties,
		TableToolbar,
		TextTransformation
	],
	licenseKey: 'GPL',
	autosave: {
		/* See: https://ckeditor.com/docs/ckeditor5/latest/features/autosave.html */
	},
	
	heading: {
		options: [
			{
				model: 'paragraph',
				title: 'Paragraph',
				class: 'ck-heading_paragraph'
			},
			{
				model: 'heading1',
				view: 'h1',
				title: 'Heading 1',
				class: 'ck-heading_heading1'
			},
			{
				model: 'heading2',
				view: 'h2',
				title: 'Heading 2',
				class: 'ck-heading_heading2'
			},
			{
				model: 'heading3',
				view: 'h3',
				title: 'Heading 3',
				class: 'ck-heading_heading3'
			},
			{
				model: 'heading4',
				view: 'h4',
				title: 'Heading 4',
				class: 'ck-heading_heading4'
			},
			{
				model: 'heading5',
				view: 'h5',
				title: 'Heading 5',
				class: 'ck-heading_heading5'
			},
			{
				model: 'heading6',
				view: 'h6',
				title: 'Heading 6',
				class: 'ck-heading_heading6'
			}
		]
	},
	htmlSupport: {
		allow: [
			{
				name: /^.*$/,
				styles: true,
				attributes: true,
				classes: true
			}
		]
	},
	image: {
		toolbar: [
			'toggleImageCaption',
			'imageTextAlternative',
			'|',
			'imageStyle:inline',
			'imageStyle:wrapText',
			'imageStyle:breakText',
			'|',
			'resizeImage',
			'|',
			// 'ckboxImageEdit'
		]
	},
	link: {
		addTargetToExternalLinks: true,
		defaultProtocol: 'https://',
		decorators: {
			toggleDownloadable: {
				mode: 'manual',
				label: 'Downloadable',
				attributes: {
					download: 'file'
				}
			}
		}
	},
	list: {
		properties: {
			styles: true,
			startIndex: true,
			reversed: true
		}
	},
	mention: {
		feeds: [
			{
				marker: '@',
				feed: [
					/* See: https://ckeditor.com/docs/ckeditor5/latest/features/mentions.html */
				]
			}
		]
	},
	table: {
		contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties']
	}
};


let editor;

ClassicEditor.create(
    document.querySelector('#editor'),
    editorConfig
)
    .then(instance => {
        console.log('Editor was initialized');
        editor = instance;
        editor.model.document.on('change:data', () => {
            editor.updateSourceElement();
        });
    })
    .catch(error => {
        console.error(error);
    });

// Client-side guards: block oversized submissions before they leave the browser
// (mirrors server limits and prevents 413 Content Too Large responses).
const MAX_THUMBNAIL_BYTES = 2 * 1024 * 1024; // 2MB — matches validation max:2048
const MAX_CONTENT_BYTES = 5 * 1024 * 1024;   // 5MB — content is plain HTML once images upload separately
const blogForm = document.querySelector('#blogForm');
if (blogForm) {
    blogForm.addEventListener('submit', function (e) {
        if (editor) {
            editor.updateSourceElement();
        }

        const thumbnailInput = blogForm.querySelector('input[name="thumbnail"]');
        if (thumbnailInput && thumbnailInput.files.length && thumbnailInput.files[0].size > MAX_THUMBNAIL_BYTES) {
            e.preventDefault();
            window.alert('Thumbnail is too large. Please choose an image of 2MB or less.');
            return;
        }

        const content = editor ? editor.getData() : (document.querySelector('#editor')?.value || '');
        if (new Blob([content]).size > MAX_CONTENT_BYTES) {
            e.preventDefault();
            window.alert('The content is too large. Please insert images using the image button (they upload automatically) instead of pasting them inline.');
        }
    });
}

        </script>
@endpush

@section('script')
    <script>
        $(document).ready(function() {
            // Show/hide published_at field based on is_published checkbox
            $('#is_published').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#published_at_container').show();
                } else {
                    $('#published_at_container').hide();
                }
            });

            // Trigger on page load if checkbox is already checked
            if ($('#is_published').is(':checked')) {
                $('#published_at_container').show();
            }
        });
    </script>
@endsection

