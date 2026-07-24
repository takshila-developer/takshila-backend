@push('styles')
<link rel="stylesheet" href="https://cdn.ckeditor.com/ckeditor5/48.3.0/ckeditor5.css" crossorigin>
@endpush
@push('scripts')
<script src="https://cdn.ckeditor.com/ckeditor5/48.3.0/ckeditor5.umd.js" crossorigin></script>
<script>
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
	Emoji,
	Mention
} = window.CKEDITOR;

const editorConfig = {
	placeholder: 'Type or paste the job description here!',
	toolbar: {
		items: [
			'undo',
			'redo',
			'|',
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
		PictureEditing,
		ShowBlocks,
		Table,
		TableCaption,
		TableCellProperties,
		TableColumnResize,
		TableProperties,
		TableToolbar,
		TextTransformation
	],
	licenseKey: 'GPL',
	heading: {
		options: [
			{ model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
			{ model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_heading1' },
			{ model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
			{ model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
			{ model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
			{ model: 'heading5', view: 'h5', title: 'Heading 5', class: 'ck-heading_heading5' },
			{ model: 'heading6', view: 'h6', title: 'Heading 6', class: 'ck-heading_heading6' }
		]
	},
	htmlSupport: {
		allow: [{ name: /^.*$/, styles: true, attributes: true, classes: true }]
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
			'resizeImage'
		]
	},
	link: {
		addTargetToExternalLinks: true,
		defaultProtocol: 'https://',
		decorators: {
			toggleDownloadable: {
				mode: 'manual',
				label: 'Downloadable',
				attributes: { download: 'file' }
			}
		}
	},
	list: {
		properties: { styles: true, startIndex: true, reversed: true }
	},
	mention: { feeds: [{ marker: '@', feed: [] }] },
	table: {
		contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties']
	}
};

let editor;

ClassicEditor.create(document.querySelector('#editor'), editorConfig)
	.then(instance => {
		editor = instance;
		editor.model.document.on('change:data', () => {
			editor.updateSourceElement();
		});
	})
	.catch(error => {
		console.error(error);
	});
</script>
@endpush
