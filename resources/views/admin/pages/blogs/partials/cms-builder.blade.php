{{--
    Visual blog editor. Renders the article exactly as the Next.js page (takshilanext/app/blog/[slug]/blogDetailClient.jsx)
    lays it out, and lets the content manager edit every piece in place.

    - Section/block content is kept in the `sections` hidden input as JSON (the same contract BlockRegistry::normalizeSections expects).
    - Page-level fields (title, description, author, left CTA, sources, citation, cover, author image) are NOT duplicated:
      the canvas edits the hidden form controls in partials/form-fields, which stay the single source of truth.
    - Saving goes through fetch (JSON errors are shown in place), and unsaved work is kept as a draft in localStorage.
--}}
@php
    use App\Support\BlockRegistry;

    $allowLegacy = $allowLegacy ?? false;
    if (is_string($initialSections)) {
        $decodedSections = json_decode($initialSections, true);
        $initialSections = is_array($decodedSections) ? $decodedSections : [];
    }
    $initialSections = is_array($initialSections) ? $initialSections : [];

    $visualEditorConfig = [
        'sections' => $initialSections,
        'types' => BlockRegistry::TYPES,
        'listStyles' => BlockRegistry::LIST_STYLES,
        'defaults' => BlockRegistry::defaults(),
        'emptySection' => BlockRegistry::emptySection(),
        'termsDefaultTitle' => BlockRegistry::TERMS_DEFAULT_TITLE,
        'thumbnailUrl' => $thumbnailUrl ?? null,
        'authorImageUrl' => $authorImageUrl ?? null,
        'createdAt' => $blog->created_at?->toIso8601String(),
        'updatedAt' => $blog->updated_at?->toIso8601String(),
        'isNew' => ! $blog->exists,
        'draftKey' => 'takshila.blogDraft.'.($blog->exists ? $blog->id : 'new'),
        'uploadUrl' => route('admin.blogs.upload-image'),
        'keepAliveUrl' => route('admin.blogs.keep-alive'),
        'maxImageBytes' => 20 * 1024 * 1024,
        'maxCoverBytes' => 2 * 1024 * 1024,
    ];
    $visualEditorScript = 'dashboard/assets/js/blog-visual-editor.js';
    $visualEditorVersion = is_file(public_path($visualEditorScript)) ? filemtime(public_path($visualEditorScript)) : null;
@endphp

<div class="card border mb-4">
    <div class="card-body p-0">
        <div id="blog-visual-editor">
            <div class="bve-head">
            <div class="bve-bar">
                <div class="bve-bar-group">
                    <strong class="bve-bar-title">Article editor</strong>
                    @if ($allowLegacy)
                        <div class="bve-seg" role="radiogroup" aria-label="Content mode">
                            <label class="bve-seg-item">
                                <input type="radio" name="content_mode" id="content_mode_cms" value="cms" {{ $contentMode === 'cms' ? 'checked' : '' }}>
                                <span>Visual sections</span>
                            </label>
                            <label class="bve-seg-item">
                                <input type="radio" name="content_mode" id="content_mode_legacy" value="legacy" {{ $contentMode === 'legacy' ? 'checked' : '' }}>
                                <span>Rich-text (legacy)</span>
                            </label>
                        </div>
                    @else
                        <input type="hidden" name="content_mode" value="cms">
                    @endif
                    <div class="bve-seg" role="group" aria-label="Format selected text" data-bve-format-group>
                        <button type="button" class="bve-btn bve-fmt" data-bve-format="bold" title="Bold (Ctrl/⌘+B)" disabled><b>B</b></button>
                        <button type="button" class="bve-btn bve-fmt" data-bve-format="italic" title="Italic (Ctrl/⌘+I)" disabled><i>I</i></button>
                        <button type="button" class="bve-btn bve-fmt" data-bve-format="link" title="Link (Ctrl/⌘+K)" disabled>Link</button>
                    </div>
                </div>
                <div class="bve-bar-group">
                    <button type="button" class="bve-btn" data-bve-action="undo" disabled title="Undo the last structural change (Ctrl+Z)">Undo</button>
                    <div class="bve-seg" role="group" aria-label="View">
                        <button type="button" class="bve-btn is-active" data-bve-view="edit">Edit</button>
                        <button type="button" class="bve-btn" data-bve-view="preview">Preview</button>
                    </div>
                    <div class="bve-seg" role="group" aria-label="Zoom">
                        <button type="button" class="bve-btn is-active" data-bve-zoom="fit">Fit</button>
                        <button type="button" class="bve-btn" data-bve-zoom="actual">100%</button>
                    </div>
                    <button type="button" class="bve-btn" data-bve-action="fullscreen">Full screen</button>
                    <span class="bve-status" data-bve-status aria-live="polite"></span>
                    <button type="submit" class="bve-btn bve-save" data-bve-action="save" title="Save (Ctrl/⌘+S)">Save</button>
                </div>
            </div>
            <p class="bve-hint" data-bve-hint>
                Click any text to edit it. Select words and use <b>B</b>, <i>I</i> or <b>Link</b> above to format them.
                Press Enter for a new paragraph (in bullet points, for the next point). Paste lists and Google Sheets tables straight in.
                Use <b>+</b> to add blocks, including images.
            </p>
            <div class="bve-notices" data-bve-notices></div>
            </div>
            <div class="bve-viewport" data-bve-viewport>
                <div id="bve-canvas" data-bve-canvas></div>
            </div>
        </div>

        <input type="hidden" name="sections" id="blog-cms-sections" value="{{ json_encode($initialSections) }}">
        @error('sections')
            <div class="text-danger small px-3 py-2">{{ $message }}</div>
        @enderror
    </div>
</div>

<script type="application/json" id="blog-visual-editor-config">@json($visualEditorConfig)</script>

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Afacad+Flux:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400;1,500&display=swap" rel="stylesheet">
<style>
    /* ---------- Editor chrome (deliberately not styled like the site) ---------- */
    #blog-visual-editor { background: #e7e1d8; border-radius: 4px; overflow: clip; /* clip, not hidden: keeps the article aside sticky */ font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
    #blog-visual-editor .bve-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 14px; background: #1f2430; color: #fff; font-size: 12px; }
    #blog-visual-editor .bve-bar-group { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    #blog-visual-editor .bve-bar-title { font-size: 13px; letter-spacing: .02em; }
    #blog-visual-editor .bve-seg { display: inline-flex; border: 1px solid rgba(255,255,255,.18); border-radius: 5px; overflow: hidden; }
    #blog-visual-editor .bve-seg .bve-btn { border: 0; border-radius: 0; }
    #blog-visual-editor .bve-seg-item { position: relative; margin: 0; cursor: pointer; }
    #blog-visual-editor .bve-seg-item input { position: absolute; opacity: 0; pointer-events: none; }
    #blog-visual-editor .bve-seg-item span { display: block; padding: 5px 11px; color: rgba(255,255,255,.75); }
    #blog-visual-editor .bve-seg-item input:checked + span { background: #C09435; color: #fff; }
    #blog-visual-editor .bve-seg-item input:focus-visible + span { outline: 2px solid #fff; outline-offset: -2px; }
    #blog-visual-editor .bve-btn { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.18); color: rgba(255,255,255,.85); border-radius: 5px; padding: 5px 11px; font-size: 12px; line-height: 1.2; cursor: pointer; }
    #blog-visual-editor .bve-btn:hover { color: #fff; background: rgba(255,255,255,.12); }
    #blog-visual-editor .bve-btn.is-active { background: #C09435; color: #fff; }
    #blog-visual-editor .bve-btn:disabled { opacity: .4; cursor: default; }
    #blog-visual-editor .bve-hint { margin: 0; padding: 7px 14px; background: #2a303d; color: rgba(255,255,255,.7); font-size: 12px; }
    #blog-visual-editor .bve-hint code { color: #F0D79A; background: none; padding: 0; }
    #blog-visual-editor.is-preview .bve-hint { display: none; }
    /* The theme's overflow:hidden on .main-content would stop the toolbar (and article aside) from sticking. */
    .main-content { overflow: clip; }
    #blog-visual-editor .bve-head { position: sticky; top: 70px; z-index: 40; }
    #blog-visual-editor.is-fullscreen .bve-head { top: 0; }
    #blog-visual-editor .bve-fmt { min-width: 30px; font-family: Georgia, serif; font-size: 13px; }
    #blog-visual-editor .bve-fmt[data-bve-format="link"] { font-family: inherit; font-size: 12px; }
    #blog-visual-editor .bve-save { background: #C09435; border-color: #C09435; color: #fff; font-weight: 600; padding: 5px 16px; }
    #blog-visual-editor .bve-save:hover { background: #a77f2e; }
    #blog-visual-editor .bve-save:disabled { opacity: .6; cursor: progress; }
    #blog-visual-editor .bve-status { color: rgba(255,255,255,.65); font-size: 11.5px; }
    #blog-visual-editor .bve-status.is-dirty { color: #F0D79A; }
    #blog-visual-editor .bve-status.is-error { color: #ffb4ac; }

    /* Notices: draft restore, save errors */
    #blog-visual-editor .bve-notices:empty { display: none; }
    #blog-visual-editor .bve-notices { max-height: 45vh; overflow-y: auto; }
    #blog-visual-editor .bve-notice { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 10px 16px; padding: 10px 14px; font-size: 13px; line-height: 1.45; border-bottom: 1px solid rgba(0,0,0,.08); }
    #blog-visual-editor .bve-notice.is-info { background: #fff8e6; color: #5c4513; }
    #blog-visual-editor .bve-notice.is-error { background: #fdecea; color: #7d231b; }
    #blog-visual-editor .bve-notice.is-success { background: #e9f6ee; color: #1d5b34; }
    #blog-visual-editor .bve-notice-body { flex: 1 1 420px; }
    #blog-visual-editor .bve-notice-actions { display: flex; gap: 8px; }
    #blog-visual-editor .bve-notice button { border: 1px solid currentColor; background: transparent; color: inherit; border-radius: 5px; padding: 3px 10px; font-size: 12px; font-weight: 600; cursor: pointer; }
    #blog-visual-editor .bve-notice button.is-primary { background: #1f2430; border-color: #1f2430; color: #fff; }
    #blog-visual-editor .bve-notice ul { margin: 6px 0 0; padding-left: 18px; }
    #blog-visual-editor .bve-notice li { margin: 2px 0; }
    #blog-visual-editor .bve-notice li button { border: 0; padding: 0; text-decoration: underline; font-weight: 500; font-size: 13px; text-align: left; }

    /* Field-level messages + error flash */
    #blog-visual-editor .bve-msg { display: block; margin: 4px 0 2px; font: 500 12px/1.4 system-ui, -apple-system, "Segoe UI", sans-serif; letter-spacing: 0; text-transform: none; color: #b4443c; text-align: left; }
    #blog-visual-editor .bve-flash { animation: bve-flash 1.6s ease-out 1; border-radius: 8px; }
    @keyframes bve-flash { 0%, 40% { box-shadow: 0 0 0 4px rgba(180,68,60,.45); } 100% { box-shadow: 0 0 0 4px rgba(180,68,60,0); } }

    /* Image block */
    #blog-visual-editor .bve-dropzone { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; min-height: 220px; padding: 24px; border: 2px dashed rgba(109,59,84,.35); border-radius: 16px; background: rgba(255,255,255,.4); color: #6d3b54; font: 500 14px/1.4 system-ui, sans-serif; text-align: center; cursor: pointer; }
    #blog-visual-editor .bve-dropzone:hover,
    #blog-visual-editor .bve-dropzone:focus-visible,
    #blog-visual-editor .bve-dropzone.is-over { border-color: #C09435; background: rgba(255,255,255,.75); outline: none; }
    #blog-visual-editor .bve-dropzone svg { width: 28px; height: 28px; }
    #blog-visual-editor .bve-dropzone small { color: #7a5d63; font-size: 12px; }
    #blog-visual-editor .bve-dropzone.is-busy { cursor: progress; }
    #blog-visual-editor .bve-dropzone .bve-msg { text-align: center; font-size: 13px; }
    #blog-visual-editor .bve-alt { display: flex; align-items: center; gap: 8px; font: 500 12px/1.4 system-ui, sans-serif; color: #7a5d63; }
    #blog-visual-editor .bve-alt .bve-edit { flex: 1; font: 400 13px/1.5 system-ui, sans-serif; border-color: rgba(109,59,84,.25); background: rgba(255,255,255,.5); }
    #blog-visual-editor .bve-viewport { overflow: clip; }
    #blog-visual-editor.is-actual .bve-viewport { overflow-x: auto; }
    #bve-canvas { width: 1168px; margin: 0 auto; }

    #blog-visual-editor.is-fullscreen { position: fixed; inset: 0; z-index: 1040; border-radius: 0; display: flex; flex-direction: column; }
    #blog-visual-editor.is-fullscreen .bve-viewport { flex: 1; overflow-y: auto; }
    body.bve-lock { overflow: hidden; }

    /* ---------- Scoped reset: Tailwind runs without preflight, so neutralise Bootstrap/theme element styles here ---------- */
    #bve-canvas *, #bve-canvas *::before, #bve-canvas *::after { box-sizing: border-box; border: 0 solid currentColor; }
    #bve-canvas :is(h1, h2, h3, h4, p, ol, ul, dl, dt, dd, figure, blockquote, label) { margin: 0; padding: 0; font-size: inherit; font-weight: inherit; line-height: inherit; color: inherit; }
    #bve-canvas :is(ol, ul) { list-style: none; }
    #bve-canvas table { border-collapse: collapse; }
    #bve-canvas :is(th, td) { padding: 0; text-align: left; }
    #bve-canvas caption { caption-side: top; padding: 0; color: inherit; text-align: left; }
    #bve-canvas img { display: block; max-width: 100%; }
    #bve-canvas a { color: inherit; text-decoration: inherit; }
    #bve-canvas a:hover { color: inherit; }
    /* The admin theme forces `a { text-decoration: none !important }`. */
    #bve-canvas a.underline { text-decoration-line: underline !important; text-underline-offset: 3px; }
    #bve-canvas button { background: transparent; padding: 0; margin: 0; font: inherit; color: inherit; cursor: pointer; }
    #bve-canvas .bve-page { font-size: 16px; line-height: 1.5; letter-spacing: normal; }

    /* ---------- In-place fields ---------- */
    #blog-visual-editor .bve-edit {
        display: block; width: calc(100% + 10px); margin: 0 -5px; padding: 0 4px;
        font: inherit; letter-spacing: inherit; text-transform: inherit; text-align: inherit; color: inherit; line-height: inherit;
        background: transparent; border: 1px dashed transparent; border-radius: 4px; box-shadow: none; outline: none;
        resize: none; overflow: hidden; field-sizing: content;
    }
    #blog-visual-editor .bve-edit.is-inline { display: inline-block; width: auto; min-width: 5ch; margin: 0; }
    #blog-visual-editor .bve-edit:hover { border-color: rgba(192,148,53,.6); }
    #blog-visual-editor .bve-edit:focus { border-color: #C09435; background: rgba(192,148,53,.07); }
    #blog-visual-editor .bve-edit::placeholder { color: currentColor; opacity: .38; }
    #blog-visual-editor .bve-edit.is-invalid { border-style: solid; border-color: #b4443c; background: rgba(180,68,60,.06); }
    #blog-visual-editor .bve-edit.is-href { font: 500 11px/1.4 system-ui, sans-serif; letter-spacing: 0; text-transform: none; opacity: .75; }

    /* ---------- Hover outlines + controls ---------- */
    #blog-visual-editor .bve-section,
    #blog-visual-editor .bve-block,
    #blog-visual-editor .bve-item,
    #blog-visual-editor .bve-hoverable { position: relative; }
    #blog-visual-editor .bve-section::after { content: ""; position: absolute; inset: -16px -18px; border: 1px dashed transparent; border-radius: 12px; pointer-events: none; }
    #blog-visual-editor .bve-section:hover::after,
    #blog-visual-editor .bve-section:focus-within::after { border-color: rgba(109,59,84,.28); }
    #blog-visual-editor .bve-block::after { content: ""; position: absolute; inset: -6px -8px; border: 1px solid transparent; border-radius: 8px; pointer-events: none; }
    #blog-visual-editor .bve-block:hover::after,
    #blog-visual-editor .bve-block:focus-within::after { border-color: rgba(192,148,53,.45); }

    #blog-visual-editor .bve-tools { position: absolute; z-index: 25; display: flex; align-items: center; gap: 2px; padding: 3px; background: #1f2430; color: #fff; border-radius: 7px; box-shadow: 0 6px 18px rgba(31,36,48,.25); font: 500 11px/1 system-ui, sans-serif; letter-spacing: 0; text-transform: none; white-space: nowrap;
        /* Hidden state waits before fading out, so the pointer has time to travel from the content to the bar. */
        opacity: 0; visibility: hidden; transition: opacity .15s ease .3s, visibility 0s linear .45s; }
    /* Invisible hover bridge covering the gap between the bar and what it controls. */
    #blog-visual-editor .bve-tools::after { content: ""; position: absolute; }
    #blog-visual-editor .bve-section:hover > .bve-tools,
    #blog-visual-editor .bve-section:focus-within > .bve-tools,
    #blog-visual-editor .bve-block:hover > .bve-tools,
    #blog-visual-editor .bve-block:focus-within > .bve-tools,
    #blog-visual-editor .bve-item:hover > .bve-tools,
    #blog-visual-editor .bve-item:focus-within > .bve-tools,
    #blog-visual-editor .bve-hoverable:hover .bve-tools,
    #blog-visual-editor .bve-hoverable:focus-within .bve-tools { opacity: 1; visibility: visible; transition-delay: 0s; }
    #blog-visual-editor .bve-tools-section { right: -18px; bottom: calc(100% + 18px); }
    #blog-visual-editor .bve-tools-section::after { left: 0; right: 0; top: 100%; height: 22px; }
    #blog-visual-editor .bve-tools-block-side { right: calc(100% + 14px); top: -4px; flex-direction: column; }
    #blog-visual-editor .bve-tools-block-side::after { top: 0; bottom: 0; left: 100%; width: 18px; }
    #blog-visual-editor .bve-tools-block-top { right: -8px; bottom: calc(100% + 8px); }
    #blog-visual-editor .bve-tools-block-top::after { left: 0; right: 0; top: 100%; height: 12px; }
    #blog-visual-editor .bve-tools-item { left: calc(100% + 6px); top: 50%; transform: translateY(-50%); flex-direction: column; }
    #blog-visual-editor .bve-tools-item::after { top: 0; bottom: 0; right: 100%; width: 10px; }
    #blog-visual-editor .bve-tools-inline { position: static; box-shadow: none; display: inline-flex; }
    #blog-visual-editor .bve-block:hover .bve-table-tools .bve-tools,
    #blog-visual-editor .bve-block:focus-within .bve-table-tools .bve-tools { opacity: 1; visibility: visible; transition-delay: 0s; }
    #blog-visual-editor .bve-tools-row { position: static; display: inline-flex; }
    #blog-visual-editor .bve-tools-label { padding: 0 7px; color: #F0D79A; text-transform: uppercase; letter-spacing: .08em; font-size: 10px; font-weight: 600; }
    #blog-visual-editor .bve-tools-sep { width: 1px; align-self: stretch; margin: 2px 3px; background: rgba(255,255,255,.15); }
    #blog-visual-editor .bve-icon { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 5px; color: rgba(255,255,255,.85); }
    #blog-visual-editor .bve-icon:hover { background: rgba(255,255,255,.12); color: #fff; }
    #blog-visual-editor .bve-icon.is-danger:hover { background: #b4443c; }
    #blog-visual-editor .bve-icon svg { width: 14px; height: 14px; }
    #blog-visual-editor .bve-tools label { display: inline-flex; align-items: center; gap: 5px; padding: 0 6px; margin: 0; cursor: pointer; color: rgba(255,255,255,.85); }
    #blog-visual-editor .bve-tools input[type="checkbox"] { accent-color: #C09435; margin: 0; }
    #blog-visual-editor .bve-tools select,
    #blog-visual-editor .bve-tools input[type="text"] { height: 24px; padding: 0 6px; border: 1px solid rgba(255,255,255,.2); border-radius: 5px; background: #2a303d; color: #fff; font: inherit; }
    #blog-visual-editor .bve-tools input[type="text"] { width: 150px; }

    /* Inserter between blocks + add buttons */
    #blog-visual-editor .bve-inserter { position: absolute; left: 0; right: 0; top: -18px; height: 14px; z-index: 15; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity .12s; }
    #blog-visual-editor .bve-inserter.is-open,
    #blog-visual-editor .bve-inserter:hover,
    #blog-visual-editor .bve-inserter:focus-within { opacity: 1; }
    #blog-visual-editor .bve-inserter::before { content: ""; position: absolute; left: 0; right: 0; top: 50%; height: 1px; background: #C09435; }
    #blog-visual-editor .bve-inserter > button { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #C09435; color: #fff; font: 600 16px/1 system-ui, sans-serif; }
    #blog-visual-editor .bve-add { position: relative; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 11px 12px; border: 1px dashed rgba(109,59,84,.38); border-radius: 10px; background: rgba(255,255,255,.35); color: #6d3b54; font: 600 12px/1 system-ui, sans-serif; letter-spacing: .03em; }
    #blog-visual-editor .bve-add:hover { background: rgba(255,255,255,.7); border-color: #6d3b54; }
    #blog-visual-editor .bve-add.is-small { width: auto; display: inline-flex; padding: 7px 12px; }
    #blog-visual-editor .bve-add.is-strong { border-style: solid; border-color: #C09435; color: #a77f2e; padding: 16px; font-size: 13px; }
    #blog-visual-editor .bve-anchor { position: relative; }

    /* Block palette */
    #blog-visual-editor .bve-palette { position: absolute; z-index: 60; top: calc(100% + 8px); left: 50%; transform: translateX(-50%); width: 460px; display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 8px; background: #fff; border-radius: 12px; box-shadow: 0 18px 48px rgba(31,36,48,.22), 0 0 0 1px rgba(31,36,48,.06); font-family: system-ui, sans-serif; text-transform: none; letter-spacing: 0; }
    #blog-visual-editor .bve-palette button { display: flex; align-items: flex-start; gap: 10px; padding: 9px 10px; border-radius: 8px; text-align: left; color: #2b1016; }
    #blog-visual-editor .bve-palette button:hover,
    #blog-visual-editor .bve-palette button:focus-visible { background: #f5efe7; outline: none; }
    #blog-visual-editor .bve-palette .bve-pal-icon { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 7px; background: #efe5d8; color: #6d3b54; }
    #blog-visual-editor .bve-palette .bve-pal-icon svg { width: 16px; height: 16px; }
    #blog-visual-editor .bve-palette strong { display: block; font-size: 13px; font-weight: 600; }
    #blog-visual-editor .bve-palette small { display: block; margin-top: 2px; font-size: 11.5px; line-height: 1.35; color: #7a5d63; }

    /* Misc in-canvas helpers */
    #blog-visual-editor .bve-chip { display: inline-flex; align-items: center; gap: 6px; padding: 3px 8px; border-radius: 999px; background: #1f2430; color: #F0D79A; font: 600 10px/1.2 system-ui, sans-serif; letter-spacing: .06em; text-transform: uppercase; }
    #blog-visual-editor .bve-note { padding: 18px 20px; border: 1px dashed rgba(109,59,84,.35); border-radius: 12px; color: #7a5d63; font: 400 14px/1.5 system-ui, sans-serif; background: rgba(255,255,255,.35); }
    #blog-visual-editor .bve-note strong { color: #2b1016; }
    #blog-visual-editor .bve-media-overlay { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0); opacity: 0; transition: all .15s; cursor: pointer; }
    #blog-visual-editor .bve-media:hover .bve-media-overlay { opacity: 1; background: rgba(0,0,0,.35); }
    #blog-visual-editor .bve-media-overlay span { padding: 5px 10px; border-radius: 999px; background: #fff; color: #1f2430; font: 600 11px/1.2 system-ui, sans-serif; }
    #blog-visual-editor .bve-table-tools th,
    #blog-visual-editor .bve-table-tools td { padding: 0 0 6px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.tailwindcss.com"></script>
<script>
    // Scoped Tailwind: utilities only apply inside the canvas and Bootstrap's base styles stay untouched.
    tailwind.config = {
        important: '#bve-canvas',
        corePlugins: { preflight: false },
        theme: {
            extend: {
                fontFamily: {
                    afacad: ['"Afacad Flux"', 'Afacad', 'system-ui', 'sans-serif'],
                    cormorant: ['"Cormorant Garamond"', 'Cormorant', 'Georgia', 'serif'],
                },
            },
        },
    };
</script>
<script src="{{ asset($visualEditorScript) }}?v={{ $visualEditorVersion }}"></script>
@endpush
