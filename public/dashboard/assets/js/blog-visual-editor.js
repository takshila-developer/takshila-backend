/*
 * Takshila blog visual editor (admin).
 *
 * Renders a blog article the way takshilanext/app/blog/[slug]/blogDetailClient.jsx does - same Tailwind
 * classes, tokens and structure - and makes every piece editable in place.
 *
 * Data flow:
 *  - Sections/blocks live in `sections` (state) and are serialised into the #blog-cms-sections hidden input,
 *    using exactly the shape App\Support\BlockRegistry::normalizeSections() accepts.
 *  - Page-level fields (title, description, author, left CTA, sources, citation, images) are not stored here:
 *    canvas fields read from and write to the existing form controls, which stay the single source of truth.
 *
 * Config comes from the JSON block rendered by resources/views/admin/pages/blogs/partials/cms-builder.blade.php.
 */
(function () {
    'use strict';

    /* ------------------------------------------------------------------ */
    /* Frontend design tokens & class recipes (kept in step with the JSX)  */
    /* ------------------------------------------------------------------ */
    const SANS = 'font-afacad';
    const SERIF = 'font-cormorant';
    const MONO = `${SANS} text-[11px] leading-[15px] font-semibold tracking-[2.4px] uppercase`;
    const MONO_PLUM = `${MONO} text-[color:var(--plum)]`;
    const MONO_SOFT = `${MONO} text-[color:var(--muted)]`;
    const ULINK = `${MONO} text-[color:var(--ink)] underline`;
    const TOKENS = '--ink:#2b1016;--muted:#7a5d63;--plum:#6d3b54;--gold:#c09435;--gold-deep:#a77f2e;'
        + '--cream:#f5efe7;--sand:#efe5d8;--line:#eadfd3;--paper:#f8f3ec;';
    const PAGE_WIDTH = 1168;
    const HISTORY_LIMIT = 60;
    const HREF_PATTERN = /^(https?:\/\/|\/|#)/i;

    const BLOCK_INFO = {
        text: { icon: 'text', hint: 'A paragraph of body copy' },
        highlight: { icon: 'quote', hint: 'Answer box or pull quote' },
        list: { icon: 'list', hint: 'Numbered points, key takeaways or steps' },
        table: { icon: 'table', hint: 'A comparison table' },
        faq: { icon: 'faq', hint: 'Questions with expandable answers' },
        terms: { icon: 'terms', hint: 'Glossary of terms used' },
        cta: { icon: 'cta', hint: 'Call to action with a gold button' },
    };
    const ITEM_DEFAULTS = {
        list: { title: '', body: '' },
        faq: { q: '', a: '' },
        terms: { term: '', definition: '' },
    };

    const ICONS = {
        up: '<path d="M12 19V5M6 11l6-6 6 6"/>',
        down: '<path d="M12 5v14M6 13l6 6 6-6"/>',
        copy: '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
        trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        plus: '<path d="M12 5v14M5 12h14"/>',
        close: '<path d="M6 6l12 12M18 6 6 18"/>',
        external: '<path d="M7 17 17 7M8 7h9v9"/>',
        text: '<path d="M4 6h16M4 12h16M4 18h10"/>',
        quote: '<path d="M5 4v16M9 8h10M9 12h10M9 16h6"/>',
        list: '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
        table: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/>',
        faq: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17h.01"/>',
        terms: '<path d="M4 5h6v14H4zM14 7h6M14 12h6M14 17h4"/>',
        cta: '<rect x="3" y="8" width="18" height="8" rx="4"/><path d="M10 12h4"/>',
    };

    /* ------------------------------------------------------------------ */
    /* Small DOM helpers                                                   */
    /* ------------------------------------------------------------------ */
    function h(tag, props, ...children) {
        const el = document.createElement(tag);
        Object.entries(props || {}).forEach(([key, value]) => {
            if (value === null || value === undefined || value === false) return;
            if (key === 'class') el.className = value;
            else if (key === 'text') el.textContent = value;
            else if (key.startsWith('on') && typeof value === 'function') el.addEventListener(key.slice(2).toLowerCase(), value);
            else if (key === 'value' || key === 'checked') el[key] = value;
            else el.setAttribute(key, value === true ? '' : String(value));
        });
        appendChildren(el, children);
        return el;
    }

    function appendChildren(el, children) {
        children.flat(Infinity).forEach((child) => {
            if (child === null || child === undefined || child === false) return;
            el.append(child instanceof Node ? child : String(child));
        });
    }

    function icon(name, className) {
        const template = document.createElement('template');
        template.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"${className ? ` class="${className}"` : ''}>${ICONS[name] || ''}</svg>`;
        return template.content.firstChild;
    }

    const pad = (n) => String(n).padStart(2, '0');
    const str = (value) => (value === null || value === undefined ? '' : String(value));
    const clone = (value) => JSON.parse(JSON.stringify(value));
    const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);

    function slugify(value) {
        return str(value).toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }

    function formatDate(value) {
        if (!value) return '';
        const date = new Date(String(value).replace(' ', 'T'));
        return Number.isNaN(date.getTime())
            ? ''
            : date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
    }

    function readImageFile(input, callback) {
        const file = input && input.files && input.files[0];
        if (!file || !/^image\//.test(file.type)) {
            callback(null);
            return;
        }
        const reader = new FileReader();
        reader.onload = () => callback(reader.result);
        reader.readAsDataURL(file);
    }

    const nativeFieldSizing = !!(window.CSS && CSS.supports && CSS.supports('field-sizing', 'content'));
    const zoomSupported = !!(window.CSS && CSS.supports && CSS.supports('zoom', '0.5'));

    function autogrow(el) {
        if (nativeFieldSizing || !el || el.tagName !== 'TEXTAREA') return;
        el.style.height = 'auto';
        el.style.height = `${el.scrollHeight}px`;
    }

    function fitInput(el) {
        el.size = Math.max(5, (el.value || el.placeholder || '').length + 1);
    }

    function validateHref(el) {
        const value = el.value.trim();
        const ok = value === '' || HREF_PATTERN.test(value);
        el.classList.toggle('is-invalid', !ok);
        el.title = ok ? '' : 'Links must start with https://, http://, / or # - anything else is discarded on save.';
    }

    /* ------------------------------------------------------------------ */
    /* Editor                                                              */
    /* ------------------------------------------------------------------ */
    function createEditor(root, form, sectionsInput, config) {
        const canvas = root.querySelector('[data-bve-canvas]');
        const viewport = root.querySelector('[data-bve-viewport]');
        const undoButton = root.querySelector('[data-bve-action="undo"]');
        const fullscreenButton = root.querySelector('[data-bve-action="fullscreen"]');
        const types = config.types || {};
        const defaults = config.defaults || {};

        let sections = normalizeSections(config.sections);
        let preview = false;
        let fit = zoomSupported;
        let history = [];
        let pendingFocus = null;
        let palette = null;
        let activeId = '';
        let focusNewSource = false;
        let coverSrc = config.thumbnailUrl || '';
        let authorSrc = config.authorImageUrl || '';

        // Rebuilt on every render.
        let bindings = [];
        let liveUpdaters = [];
        let tocHost = null;
        let sourcesHost = null;
        let tocFrame = 0;

        /* ---------- form access ---------- */
        const control = (name) => {
            const el = form.elements.namedItem(name);
            return el && !(el instanceof RadioNodeList) ? el : null;
        };
        const valueOf = (name) => {
            const el = control(name);
            return el ? str(el.value) : '';
        };
        const mode = () => {
            const checked = form.querySelector('input[name="content_mode"]:checked');
            return checked ? checked.value : 'cms';
        };

        /* ---------- data normalisation (mirrors BlockRegistry; the server normalises again on save) ---------- */
        function normalizeBlock(block) {
            const base = defaults[block.type] ? clone(defaults[block.type]) : { type: block.type };
            const merged = { ...base, ...block };

            if (block.type === 'list' || block.type === 'faq' || block.type === 'terms') {
                merged.items = (Array.isArray(block.items) ? block.items : base.items || [])
                    .filter(isObject)
                    .map((item) => ({ ...ITEM_DEFAULTS[block.type], ...item }));
            }
            if (block.type === 'faq') delete merged.title;
            if (block.type === 'list' && !config.listStyles[merged.style]) merged.style = 'bullets';
            if (block.type === 'highlight') {
                merged.variant = merged.variant === 'box' ? 'box' : 'quote';
                merged.is_excerpt = merged.variant === 'box' && Boolean(merged.is_excerpt);
            }
            if (block.type === 'table') {
                merged.columns = (Array.isArray(block.columns) ? block.columns : base.columns || ['']).map(str);
                if (!merged.columns.length) merged.columns = [''];
                merged.rows = (Array.isArray(block.rows) ? block.rows : []).filter(Array.isArray).map((row) => row.map(str));
                fitRows(merged);
            }
            return merged;
        }

        function normalizeSections(raw) {
            return (Array.isArray(raw) ? raw : []).filter(isObject).map((section) => {
                if (section.type === 'cta') {
                    return {
                        type: 'content', title: '', anchor: str(section.anchor), show_heading: false, numbered: false,
                        blocks: [normalizeBlock({ type: 'cta', title: section.title, text: section.text, button: section.button, href: section.href })],
                    };
                }
                return {
                    type: 'content',
                    title: str(section.title),
                    label: str(section.label),
                    anchor: str(section.anchor),
                    show_heading: section.show_heading !== false,
                    numbered: Boolean(section.numbered),
                    blocks: (Array.isArray(section.blocks) ? section.blocks : [])
                        .filter((block) => isObject(block) && Object.prototype.hasOwnProperty.call(types, block.type))
                        .map(normalizeBlock),
                };
            });
        }

        function fitRows(block) {
            const width = block.columns.length;
            block.rows.forEach((row) => {
                while (row.length < width) row.push('');
                row.length = width;
            });
        }

        /* ---------- state plumbing ---------- */
        function commit() {
            sectionsInput.value = JSON.stringify(sections);
        }

        function changed() {
            commit();
            cancelAnimationFrame(tocFrame);
            tocFrame = requestAnimationFrame(renderToc);
        }

        const set = (target, key) => (value) => {
            target[key] = value;
            changed();
        };

        function mutate(fn) {
            history.push(JSON.stringify(sections));
            if (history.length > HISTORY_LIMIT) history.shift();
            fn();
            render();
        }

        function undo() {
            if (!history.length) return;
            sections = JSON.parse(history.pop());
            render();
        }

        function move(list, index, direction) {
            const next = index + direction;
            if (next < 0 || next >= list.length) return;
            [list[index], list[next]] = [list[next], list[index]];
        }

        function sectionId(section, index) {
            return slugify(section.anchor) || slugify(section.title) || `section-${index + 1}`;
        }

        function sectionLabel(section, index) {
            const first = section.blocks[0];
            return section.title
                || (first && (first.label || first.title))
                || (first && first.type === 'list' && first.style === 'takeaways' ? 'Key takeaways' : '')
                || `Section ${index + 1}`;
        }

        /* ---------- editable primitives ---------- */
        function editor(value, onChange, opts = {}) {
            const single = Boolean(opts.single);
            const el = document.createElement(single ? 'input' : 'textarea');
            el.className = `bve-edit${opts.inline ? ' is-inline' : ''}${opts.href ? ' is-href' : ''}`;
            if (single) el.type = 'text';
            else el.rows = 1;
            el.value = str(value);
            el.placeholder = opts.placeholder || '';
            el.setAttribute('aria-label', opts.label || opts.placeholder || 'Text');
            if (opts.max) el.maxLength = opts.max;
            if (single && opts.inline) fitInput(el);
            if (opts.href) validateHref(el);

            el.addEventListener('input', () => {
                if (opts.noNewline && !single && /[\r\n]/.test(el.value)) el.value = el.value.replace(/[\r\n]+/g, ' ');
                onChange(el.value);
                autogrow(el);
                if (single && opts.inline) fitInput(el);
                if (opts.href) validateHref(el);
            });
            if (single || opts.noNewline) {
                // Enter must never submit the blog form from inside the canvas.
                el.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') event.preventDefault();
                });
            }
            return el;
        }

        /** A section/block field: an in-place editor while editing, the frontend's static element in preview. */
        function text(tag, className, value, onChange, opts = {}) {
            if (preview) {
                const shown = value || (typeof opts.fallback === 'function' ? opts.fallback() : opts.fallback);
                return shown ? h(tag, { class: className, text: shown }) : null;
            }
            return h(tag, { class: className }, editor(value, onChange, opts));
        }

        /** A field backed by an existing form control (title, author, left CTA…). */
        function bound(name, tag, className, opts = {}) {
            if (!control(name)) return null;
            if (preview) {
                const shown = valueOf(name) || (typeof opts.fallback === 'function' ? opts.fallback() : '');
                return shown ? h(tag, { class: className, text: shown }) : null;
            }
            const el = editor(valueOf(name), (value) => {
                const target = control(name);
                if (target) target.value = value;
                syncBindings(name, el);
                refreshLive();
            }, opts);
            bindings.push({ name, el });
            return h(tag, { class: className }, el);
        }

        function syncBindings(name, except) {
            const value = valueOf(name);
            bindings.forEach((binding) => {
                if (binding.name !== name || binding.el === except || binding.el.value === value) return;
                binding.el.value = value;
                autogrow(binding.el);
                if (binding.el.tagName === 'INPUT' && binding.el.classList.contains('is-inline')) fitInput(binding.el);
            });
        }

        function live(fn) {
            liveUpdaters.push(fn);
        }

        function refreshLive() {
            liveUpdaters.forEach((fn) => fn());
        }

        function toolButton(name, title, onClick, opts = {}) {
            return h('button', {
                type: 'button',
                class: `bve-icon${opts.danger ? ' is-danger' : ''}`,
                title,
                'aria-label': title,
                disabled: opts.disabled,
                onClick,
            }, icon(name));
        }

        function toolCheckbox(label, checked, onChange) {
            return h('label', null,
                h('input', { type: 'checkbox', checked: Boolean(checked), onChange: (event) => onChange(event.target.checked) }),
                label);
        }

        function toolSelect(options, value, onChange, label) {
            return h('select', { 'aria-label': label, onChange: (event) => onChange(event.target.value) },
                Object.entries(options).map(([optionValue, optionLabel]) => {
                    const option = h('option', { value: optionValue, text: optionLabel });
                    option.selected = optionValue === value;
                    return option;
                }));
        }

        const sep = () => h('span', { class: 'bve-tools-sep' });

        function itemTools(list, index, onRemove) {
            return h('div', { class: 'bve-tools bve-tools-item' },
                toolButton('up', 'Move up', () => mutate(() => move(list, index, -1)), { disabled: index === 0 }),
                toolButton('down', 'Move down', () => mutate(() => move(list, index, 1)), { disabled: index === list.length - 1 }),
                toolButton('trash', 'Remove', onRemove || (() => mutate(() => list.splice(index, 1))), { danger: true }));
        }

        function addButton(label, onClick, extraClass) {
            return h('button', { type: 'button', class: `bve-add is-small${extraClass ? ` ${extraClass}` : ''}`, onClick }, icon('plus', 'h-[14px] w-[14px]'), label);
        }

        function secLabel(left, right) {
            return h('div', { class: 'flex items-center justify-between gap-[16px] border-t border-[var(--ink)] pt-[12px]' }, left, right);
        }

        function mediaOverlay(label, onClick) {
            return h('button', { type: 'button', class: 'bve-media-overlay', onClick }, h('span', { text: label }));
        }

        /* ---------- block palette ---------- */
        function openPalette(host, onPick) {
            const toggledOff = palette && palette.parentElement === host;
            closePalette();
            if (toggledOff) return;

            palette = h('div', { class: 'bve-palette', role: 'menu' },
                Object.entries(types).map(([type, label]) => h('button', {
                    type: 'button',
                    role: 'menuitem',
                    onClick: () => {
                        closePalette();
                        onPick(type);
                    },
                },
                h('span', { class: 'bve-pal-icon' }, icon((BLOCK_INFO[type] || {}).icon || 'text')),
                h('span', null, h('strong', { text: label }), h('small', { text: (BLOCK_INFO[type] || {}).hint || '' })))));
            host.classList.add('is-open');
            host.append(palette);
            const first = palette.querySelector('button');
            if (first) first.focus({ preventScroll: true });
        }

        function closePalette() {
            if (!palette) return;
            if (palette.parentElement) palette.parentElement.classList.remove('is-open');
            palette.remove();
            palette = null;
        }

        function insertBlock(sectionIndex, blockIndex, type) {
            mutate(() => {
                sections[sectionIndex].blocks.splice(blockIndex, 0, normalizeBlock(clone(defaults[type] || { type })));
            });
            focusAfterRender(`[data-block="${sectionIndex}-${blockIndex}"]`);
        }

        function focusAfterRender(selector) {
            pendingFocus = selector;
            applyPendingFocus();
        }

        function applyPendingFocus() {
            if (!pendingFocus) return;
            const target = canvas.querySelector(pendingFocus);
            pendingFocus = null;
            if (!target) return;
            const field = target.querySelector('.bve-edit');
            target.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            if (field) field.focus({ preventScroll: true });
        }

        /* ------------------------------------------------------------------ */
        /* Blocks (one renderer per BlockRegistry type)                        */
        /* ------------------------------------------------------------------ */
        function renderText(block) {
            return text('p', `${SANS} text-[18px] font-normal leading-[31.5px] text-[color:var(--ink)]`,
                block.body, set(block, 'body'), { placeholder: 'Write a paragraph…' });
        }

        function renderHighlight(block) {
            if (block.variant === 'box') {
                return h('div', { class: 'relative flex flex-col gap-[22px] rounded-[16px] bg-[var(--sand)] px-[36px] pb-[40px] pt-[36px]' },
                    !preview && block.is_excerpt ? h('span', { class: 'bve-chip absolute right-[16px] top-[14px]', text: 'Blog excerpt' }) : null,
                    text('p', `${MONO} text-[color:var(--ink)]`, block.label, set(block, 'label'),
                        { placeholder: 'Label, e.g. The short answer', noNewline: true, max: 80 }),
                    text('p', `${SANS} text-[24px] font-normal leading-[34.8px] text-[color:var(--ink)]`, block.body, set(block, 'body'),
                        { placeholder: 'The answer, in two or three sentences' }));
            }
            return text('blockquote', `${SANS} border-l-2 border-[var(--gold)] pl-[20px] text-[19px] font-medium leading-[30.4px] text-[color:var(--ink)]`,
                block.body, set(block, 'body'), { placeholder: 'A pull quote that deserves emphasis' });
        }

        function renderList(block) {
            const items = block.items;
            const visible = preview ? items.filter((item) => item.title || item.body) : items;
            const listTitle = block.title || (block.style === 'takeaways' ? 'Key takeaways' : '');
            const count = h('span', { class: MONO_SOFT, text: `${visible.length} points` });
            let head = null;
            if (preview && listTitle) {
                head = secLabel(h('h3', { class: MONO_PLUM, text: listTitle }), count);
            } else if (!preview && (block.style === 'takeaways' || block.title)) {
                head = secLabel(text('h3', `${MONO_PLUM} flex-1`, block.title, set(block, 'title'),
                    { placeholder: 'Key takeaways', noNewline: true, max: 120 }), count);
            }

            const isSteps = block.style === 'steps';
            return h('div', { class: 'flex flex-col gap-[22px]' },
                head,
                h('ol', { class: 'list-none border-t border-[var(--ink)]' }, visible.map((item, index) => h('li', {
                    class: `${SANS} grid grid-cols-[56px_minmax(0,1fr)] gap-[8px] border-b border-[var(--line)] py-[16px] text-[17px] leading-[26.35px] text-[color:var(--ink)]${preview ? '' : ' bve-item'}`,
                },
                h('span', { class: 'text-[13px] font-semibold leading-[22.1px] tracking-[1.04px] text-[color:var(--gold-deep)]', text: pad(index + 1) }),
                h('div', null,
                    isSteps || item.title
                        ? text('strong', 'mb-[4px] block font-semibold', item.title, set(item, 'title'), { placeholder: 'Step title', noNewline: true, max: 200 })
                        : null,
                    text('p', '', item.body, set(item, 'body'), { placeholder: isSteps ? 'Describe this step' : 'Write a point' })),
                preview ? null : itemTools(items, index)))),
                preview ? null : h('div', null, addButton(isSteps ? 'Add step' : 'Add point', () => mutate(() => items.push(clone(ITEM_DEFAULTS.list))))));
        }

        function renderTable(block) {
            const columns = block.columns;
            const rows = preview ? block.rows.filter((row) => row.join('') !== '') : block.rows;
            const captionClass = 'pb-[12px] text-left text-[11px] font-semibold uppercase tracking-[1.76px] text-[color:var(--muted)]';
            const headClass = 'border-b border-t border-[var(--ink)] py-[12px] pl-0 pr-[14px] text-left align-middle text-[11px] font-semibold uppercase tracking-[1.32px]';
            const rowHeadClass = 'border-b border-[var(--line)] py-[14px] pl-0 pr-[14px] text-left align-top text-[15px] font-semibold leading-[21.75px]';
            const cellClass = 'border-b border-[var(--line)] py-[14px] pl-0 pr-[14px] align-top text-[15px] font-normal leading-[21.75px]';

            const caption = preview
                ? (block.caption ? h('caption', { class: captionClass, text: block.caption }) : null)
                : h('caption', { class: captionClass }, editor(block.caption, set(block, 'caption'), { placeholder: 'Table caption (optional)', noNewline: true, max: 200 }));

            const columnTools = preview ? null : h('tr', { class: 'bve-table-tools' },
                columns.map((_, columnIndex) => h('th', null, columns.length > 1
                    ? h('div', { class: 'bve-tools bve-tools-inline' },
                        toolButton('close', `Remove column ${columnIndex + 1}`, () => mutate(() => {
                            columns.splice(columnIndex, 1);
                            block.rows.forEach((row) => row.splice(columnIndex, 1));
                        }), { danger: true }))
                    : null)),
                h('th', null));

            const head = h('tr', null,
                columns.map((column, columnIndex) => (preview
                    ? h('th', { scope: 'col', class: headClass, text: column })
                    : h('th', { scope: 'col', class: headClass }, editor(column, (value) => {
                        columns[columnIndex] = value;
                        changed();
                    }, { placeholder: `Column ${columnIndex + 1}`, noNewline: true, max: 120 })))),
                preview ? null : h('th', { class: `${headClass} w-[34px]` }));

            const body = rows.map((row, rowIndex) => h('tr', { class: preview ? '' : 'bve-hoverable' },
                columns.map((_, cellIndex) => {
                    const cellTag = cellIndex === 0 ? 'th' : 'td';
                    const className = cellIndex === 0 ? rowHeadClass : cellClass;
                    const props = cellIndex === 0 ? { scope: 'row', class: className } : { class: className };
                    if (preview) return h(cellTag, { ...props, text: row[cellIndex] || '' });
                    return h(cellTag, props, editor(row[cellIndex], (value) => {
                        row[cellIndex] = value;
                        changed();
                    }, { placeholder: cellIndex === 0 ? 'Row label' : '—', max: 500 }));
                }),
                preview ? null : h('td', { class: `${cellClass} w-[34px] pr-0` },
                    h('div', { class: 'bve-tools bve-tools-row' },
                        toolButton('up', 'Move row up', () => mutate(() => move(block.rows, rowIndex, -1)), { disabled: rowIndex === 0 }),
                        toolButton('down', 'Move row down', () => mutate(() => move(block.rows, rowIndex, 1)), { disabled: rowIndex === block.rows.length - 1 }),
                        toolButton('trash', 'Remove row', () => mutate(() => block.rows.splice(rowIndex, 1)), { danger: true })))));

            return h('div', { class: 'overflow-x-auto' },
                h('table', { class: `${SANS} w-full min-w-[520px] border-collapse text-[15px] text-[color:var(--ink)]` },
                    caption,
                    columns.length ? h('thead', null, columnTools, head) : null,
                    h('tbody', null, body)),
                text('p', `${SANS} mt-[12px] text-[14px] leading-[22px] text-[color:var(--muted)]`, block.note, set(block, 'note'),
                    { placeholder: 'Note under the table (optional)', max: 500 }),
                preview ? null : h('div', { class: 'mt-[12px] flex gap-[8px]' },
                    addButton('Add row', () => mutate(() => block.rows.push(columns.map(() => '')))),
                    addButton('Add column', () => mutate(() => {
                        columns.push('');
                        fitRows(block);
                    }))));
        }

        function faqIcon(openClasses) {
            return h('span', {
                class: 'relative h-[34px] w-[34px] shrink-0 rounded-[50%] before:absolute before:left-1/2 before:top-1/2 before:h-[2px] before:w-[12px] before:-translate-x-1/2 before:-translate-y-1/2 before:bg-[var(--ink)] '
                    + 'after:absolute after:left-1/2 after:top-1/2 after:h-[12px] after:w-[2px] after:-translate-x-1/2 after:-translate-y-1/2 after:bg-[var(--ink)] '
                    + openClasses,
            });
        }

        function renderFaq(block) {
            const items = block.items;
            const questionClass = `${SANS} flex items-center justify-between gap-[24px] py-[24px] text-[19px] font-medium leading-[25.65px] text-[color:var(--ink)]`;
            const answerClass = `${SANS} pb-[26px] pr-[64px] text-[16px] font-normal leading-[25.6px] text-[color:var(--muted)]`;

            if (preview) {
                return h('div', null, items.filter((item) => item.q && item.a).map((item, index) => h('details', {
                    open: index === 0,
                    class: 'group border-b border-[var(--line)]',
                },
                h('summary', { class: `${questionClass} cursor-pointer list-none [&::-webkit-details-marker]:hidden` },
                    item.q,
                    faqIcon('bg-[var(--sand)] group-open:bg-[var(--gold)] group-open:after:hidden')),
                h('div', { class: answerClass }, h('p', { text: item.a })))));
            }

            // Editing: every answer is shown expanded so it can be written in place.
            return h('div', null,
                items.map((item, index) => h('div', { class: 'border-b border-[var(--line)] bve-item' },
                    h('div', { class: questionClass },
                        h('div', { class: 'flex-1' }, editor(item.q, set(item, 'q'), { placeholder: 'Question', noNewline: true, max: 300 })),
                        faqIcon('bg-[var(--gold)] after:hidden')),
                    h('div', { class: answerClass }, editor(item.a, set(item, 'a'), { placeholder: 'Answer', max: 3000 })),
                    itemTools(items, index))),
                h('div', { class: 'mt-[16px]' }, addButton('Add question', () => mutate(() => items.push(clone(ITEM_DEFAULTS.faq))))));
        }

        function renderTerms(block) {
            const items = preview ? block.items.filter((item) => item.term && item.definition) : block.items;
            if (preview && !items.length) return null;

            return h('div', null,
                text('h3', `${MONO_PLUM} border-b border-t border-[var(--ink)] py-[16px]`, block.title, set(block, 'title'),
                    { placeholder: config.termsDefaultTitle, fallback: config.termsDefaultTitle, noNewline: true, max: 120 }),
                h('dl', null, items.map((item, index) => h('div', {
                    class: `grid grid-cols-[176px_minmax(0,1fr)] gap-[24px] border-b border-[var(--line)] py-[22px]${preview ? '' : ' bve-item'}`,
                },
                text('dt', `${SANS} text-[16px] font-semibold leading-[25.6px] text-[color:var(--ink)]`, item.term, set(item, 'term'),
                    { placeholder: 'Term', noNewline: true, max: 200 }),
                text('dd', `${SANS} text-[16px] font-normal leading-[27.2px] text-[color:var(--muted)]`, item.definition, set(item, 'definition'),
                    { placeholder: 'Definition', max: 2000 }),
                preview ? null : itemTools(block.items, index)))),
                preview ? null : h('div', { class: 'mt-[16px]' }, addButton('Add term', () => mutate(() => block.items.push(clone(ITEM_DEFAULTS.terms))))));
        }

        /** Gold button used by the in-article CTA block and the left CTA. */
        function goldButton(buttonClass, label, href, stretch) {
            if (preview) {
                return label.value && href.value ? h('a', { href: '#', class: buttonClass, text: label.value }) : null;
            }
            return h('div', { class: `flex flex-col gap-[6px] ${stretch ? 'items-stretch' : 'items-center'}` },
                h('span', { class: buttonClass }, label.field),
                href.field);
        }

        function renderCta(block) {
            return h('aside', { class: 'flex flex-wrap items-center justify-between gap-[24px] border-b border-t border-[var(--ink)] py-[32px]' },
                h('div', { class: preview ? '' : 'min-w-[280px] flex-1' },
                    text('strong', `${SANS} block text-[24px] font-semibold leading-[30px] text-[color:var(--ink)]`, block.title, set(block, 'title'),
                        { placeholder: 'CTA title', noNewline: true, max: 200 }),
                    text('p', `${SANS} mt-[8px] max-w-[430px] text-[16px] font-normal leading-[24.8px] text-[color:var(--muted)]`, block.text, set(block, 'text'),
                        { placeholder: 'One line of supporting text', max: 2000 })),
                goldButton(
                    `${SANS} flex min-h-[48px] items-center justify-center rounded-[5px] bg-[var(--gold)] px-[26px] text-[12px] font-semibold uppercase tracking-[1.92px] text-white`,
                    {
                        value: block.button,
                        field: preview ? null : editor(block.button, set(block, 'button'), { placeholder: 'Button label', single: true, inline: true, max: 100 }),
                    },
                    {
                        value: block.href,
                        field: preview ? null : editor(block.href, set(block, 'href'), { placeholder: 'Link, e.g. /design-studio', single: true, href: true, label: 'Button link', max: 2048 }),
                    }));
        }

        function renderBlock(block) {
            switch (block.type) {
                case 'text': return renderText(block);
                case 'highlight': return renderHighlight(block);
                case 'list': return renderList(block);
                case 'table': return renderTable(block);
                case 'faq': return renderFaq(block);
                case 'terms': return renderTerms(block);
                case 'cta': return renderCta(block);
                default: return null;
            }
        }

        function blockSettings(block) {
            if (block.type === 'highlight') {
                return [
                    toolSelect({ box: 'Answer box', quote: 'Pull quote' }, block.variant, (value) => mutate(() => {
                        block.variant = value;
                        if (value !== 'box') block.is_excerpt = false;
                    }), 'Highlight style'),
                    block.variant === 'box'
                        ? toolCheckbox('Use as blog excerpt', block.is_excerpt, (value) => mutate(() => { block.is_excerpt = value; }))
                        : null,
                ];
            }
            if (block.type === 'list') {
                return toolSelect(config.listStyles, block.style, (value) => mutate(() => { block.style = value; }), 'List style');
            }
            return null;
        }

        function renderBlockShell(sectionIndex, blockIndex) {
            const blocks = sections[sectionIndex].blocks;
            const block = blocks[blockIndex];
            const content = renderBlock(block);
            if (preview) return content;

            const settings = blockSettings(block);
            return h('div', { class: 'bve-block', 'data-block': `${sectionIndex}-${blockIndex}` },
                h('div', { class: 'bve-inserter bve-anchor' },
                    h('button', {
                        type: 'button',
                        title: 'Insert a block here',
                        'aria-label': 'Insert a block here',
                        onClick: (event) => openPalette(event.currentTarget.parentElement, (type) => insertBlock(sectionIndex, blockIndex, type)),
                    }, '+')),
                h('div', { class: 'bve-tools bve-tools-block-side' },
                    toolButton('up', 'Move block up', () => mutate(() => move(blocks, blockIndex, -1)), { disabled: blockIndex === 0 }),
                    toolButton('down', 'Move block down', () => mutate(() => move(blocks, blockIndex, 1)), { disabled: blockIndex === blocks.length - 1 }),
                    toolButton('copy', 'Duplicate block', () => mutate(() => blocks.splice(blockIndex + 1, 0, clone(block)))),
                    toolButton('trash', 'Delete block', () => mutate(() => blocks.splice(blockIndex, 1)), { danger: true })),
                h('div', { class: 'bve-tools bve-tools-block-top' },
                    h('span', { class: 'bve-tools-label', text: types[block.type] || block.type }),
                    settings ? sep() : null,
                    settings),
                content);
        }

        /* ------------------------------------------------------------------ */
        /* Sections                                                            */
        /* ------------------------------------------------------------------ */
        function renderSection(section, sectionIndex) {
            const numberedTotal = sections.filter((item) => item.numbered).length;
            const numberedCount = sections.slice(0, sectionIndex + 1).filter((item) => item.numbered).length;
            const number = section.numbered ? `Question ${pad(numberedCount)} of ${pad(numberedTotal)}` : null;
            const id = sectionId(section, sectionIndex);

            const el = h('section', {
                class: `flex flex-col gap-[22px]${preview ? '' : ' bve-section'}`,
                'data-section': sectionIndex,
                'data-anchor': id,
            });

            if (!preview) {
                el.append(h('div', { class: 'bve-tools bve-tools-section' },
                    h('span', { class: 'bve-tools-label', text: `Section ${pad(sectionIndex + 1)}` }),
                    toolCheckbox('Show heading', section.show_heading, (value) => mutate(() => { section.show_heading = value; })),
                    toolCheckbox('Numbered question', section.numbered, (value) => mutate(() => { section.numbered = value; })),
                    h('input', {
                        type: 'text',
                        value: section.anchor,
                        placeholder: `#${slugify(section.title) || `section-${sectionIndex + 1}`}`,
                        title: 'Anchor (optional). Defaults to the heading.',
                        'aria-label': 'Section anchor',
                        maxlength: 200,
                        onInput: (event) => {
                            section.anchor = event.target.value;
                            changed();
                        },
                        onKeydown: (event) => {
                            if (event.key === 'Enter') event.preventDefault();
                        },
                    }),
                    sep(),
                    toolButton('up', 'Move section up', () => mutate(() => move(sections, sectionIndex, -1)), { disabled: sectionIndex === 0 }),
                    toolButton('down', 'Move section down', () => mutate(() => move(sections, sectionIndex, 1)), { disabled: sectionIndex === sections.length - 1 }),
                    toolButton('trash', 'Delete section', () => mutate(() => sections.splice(sectionIndex, 1)), { danger: true })));
            }

            if (section.show_heading && (section.title || !preview)) {
                // The small label is its own field. Left empty it falls back to the question number or the
                // heading (shown as the placeholder), exactly like the frontend.
                const automaticLabel = () => number || section.title || 'Small label';
                const label = preview
                    ? h('span', { class: MONO_SOFT, text: section.label || number || section.title })
                    : h('span', { class: `${MONO_SOFT} min-w-0 flex-1` }, editor(section.label, set(section, 'label'), {
                        placeholder: automaticLabel(),
                        label: 'Small label above the heading (leave empty for automatic)',
                        noNewline: true,
                        max: 120,
                    }));
                el.append(
                    secLabel(label, h('a', { href: `#${id}`, class: ULINK, text: 'Link' })),
                    text('h2', `${SERIF} text-[42px] font-medium leading-[45.36px] tracking-[-0.42px] text-[color:var(--ink)]`, section.title, (value) => {
                        section.title = value;
                        const labelField = label.querySelector('.bve-edit');
                        if (labelField) labelField.placeholder = automaticLabel();
                        changed();
                    }, { placeholder: 'Section heading', noNewline: true, max: 200 }),
                );
            } else if (!preview) {
                // Heading hidden on the site, but the title still labels the section in "In this guide".
                el.append(h('div', { class: 'flex items-center gap-[12px] border-t border-dashed border-[var(--line)] pt-[10px]' },
                    h('span', { class: 'bve-chip', text: 'Heading hidden' }),
                    h('div', { class: `${SANS} flex-1 text-[14px] text-[color:var(--muted)]` },
                        editor(section.title, set(section, 'title'), { placeholder: 'Contents label (shown in "In this guide")', noNewline: true, max: 200 }))));
            }

            section.blocks.forEach((_, blockIndex) => el.append(renderBlockShell(sectionIndex, blockIndex)));

            if (!preview) {
                el.append(h('div', { class: 'bve-anchor' },
                    h('button', {
                        type: 'button',
                        class: 'bve-add',
                        onClick: (event) => openPalette(event.currentTarget.parentElement,
                            (type) => insertBlock(sectionIndex, section.blocks.length, type)),
                    }, icon('plus', 'h-[14px] w-[14px]'), 'Add block')));
            }
            return el;
        }

        function addSection() {
            mutate(() => sections.push(clone(config.emptySection)));
            focusAfterRender(`[data-section="${sections.length - 1}"]`);
        }

        /* ------------------------------------------------------------------ */
        /* Page chrome around the content (header, aside, sources, author…)   */
        /* ------------------------------------------------------------------ */
        function publishedDate() {
            return formatDate(valueOf('published_at') || config.createdAt);
        }

        function defaultCitation() {
            const date = publishedDate();
            return `${valueOf('author_name') || 'Takshila'}. “${valueOf('title')}.” The Takshila Journal${date ? `, updated ${date}` : ''}.`;
        }

        function renderHeader() {
            const crumbTitle = h('span', { 'aria-current': 'page', class: 'text-[color:var(--ink)]' });
            live(() => { crumbTitle.textContent = valueOf('title') || 'Untitled guide'; });

            const authorInitial = h('span', { class: `${SANS} grid h-[26px] w-[26px] place-items-center rounded-[50%] bg-[var(--ink)] text-[13px] font-semibold text-[color:var(--cream)]` });
            live(() => { authorInitial.textContent = (valueOf('author_name') || 'T').charAt(0); });

            const published = h('time');
            live(() => { published.textContent = publishedDate() || 'On publish'; });

            const byline = h('dl', { class: 'mt-[48px] grid grid-cols-4 gap-[24px] border-b border-t border-b-[var(--line)] border-t-[var(--ink)] py-[16px]' },
                !preview || valueOf('author_name')
                    ? h('div', { class: 'flex flex-col gap-[7px]' },
                        h('dt', { class: MONO_SOFT, text: 'Written by' }),
                        h('dd', { class: 'flex items-center gap-[8px] text-[15px] font-normal text-[color:var(--ink)]' },
                            authorInitial,
                            bound('author_name', 'span', 'min-w-0 flex-1', { placeholder: 'Author name', single: true, max: 255 })))
                    : null,
                !preview || publishedDate()
                    ? h('div', { class: 'flex flex-col gap-[7px]' },
                        h('dt', { class: MONO_SOFT, text: 'Published' }),
                        h('dd', { class: 'flex items-center gap-[8px] text-[15px] font-normal text-[color:var(--ink)]' }, published))
                    : null,
                config.updatedAt
                    ? h('div', { class: 'flex flex-col gap-[7px]' },
                        h('dt', { class: MONO_SOFT, text: 'Updated' }),
                        h('dd', { class: 'flex items-center gap-[8px] text-[15px] font-normal text-[color:var(--ink)]' }, h('time', { text: formatDate(config.updatedAt) })))
                    : null);

            // Cover = the blog thumbnail. Clicking it opens the form's thumbnail picker.
            const coverImg = h('img', { alt: '', class: 'block h-full w-full object-cover' });
            const coverEmpty = h('div', { class: `${SANS} flex h-full w-full items-center justify-center text-[15px] text-[color:var(--muted)]`, text: 'No cover image yet - click to add one' });
            const cover = h('figure', { class: `relative mt-[40px] aspect-[16/8] overflow-hidden rounded-[16px] bg-[var(--sand)]${preview ? '' : ' bve-media'}` },
                coverImg,
                preview ? null : coverEmpty,
                !preview && control('thumbnail') ? mediaOverlay('Change cover image', () => control('thumbnail').click()) : null);
            live(() => {
                if (coverSrc) coverImg.src = coverSrc;
                else coverImg.removeAttribute('src');
                coverImg.style.display = coverSrc ? '' : 'none';
                coverEmpty.style.display = coverSrc ? 'none' : '';
                cover.style.display = preview && !coverSrc ? 'none' : '';
            });

            return h('header', { class: 'pt-[28px]' },
                h('div', { class: 'mx-auto w-[1168px] px-[40px]' },
                    h('nav', { 'aria-label': 'Breadcrumb' },
                        h('ol', { class: `${SANS} flex flex-wrap gap-[8px] text-[13px] font-normal text-[color:var(--muted)]` },
                            h('li', { class: 'flex gap-[8px]' }, h('a', { href: '#' }, 'Home'), h('span', { 'aria-hidden': 'true' }, '/')),
                            h('li', { class: 'flex gap-[8px]' }, h('a', { href: '#' }, 'Journal'), h('span', { 'aria-hidden': 'true' }, '/')),
                            h('li', { class: 'flex gap-[8px]' }, crumbTitle))),
                    h('div', { class: 'mt-[18px] grid grid-cols-[1fr_auto_1fr] items-center gap-[16px] border-b border-t border-b-[var(--line)] border-t-[var(--ink)] py-[11px]' },
                        h('p', { class: MONO_PLUM }),
                        h('p', { class: MONO_PLUM, text: 'The Takshila Journal' }),
                        bound('read_time', 'p', `${MONO_PLUM} text-right`, { placeholder: 'e.g. 7 min read', single: true, max: 50 }) || h('p')),
                    bound('title', 'h1', `${SERIF} mt-[56px] max-w-[1060px] text-[80px] font-medium leading-[80px] tracking-[-1.6px] text-[color:var(--ink)]`,
                        { placeholder: 'Guide title', noNewline: true }),
                    bound('description', 'p', `${SANS} mt-[28px] max-w-[740px] text-[24px] font-normal leading-[33.12px] text-[color:var(--muted)]`,
                        { placeholder: 'A one or two sentence description shown under the title', max: 5000 }),
                    byline,
                    cover));
        }

        function renderToc() {
            if (!tocHost) return;
            const items = [
                ...(mode() === 'cms' ? sections.map((section, index) => ({ id: sectionId(section, index), label: sectionLabel(section, index) })) : []),
                ...(filledSources().length ? [{ id: 'sources', label: 'Sources' }] : []),
            ];
            if (!items.some((item) => item.id === activeId)) activeId = items[0] ? items[0].id : '';

            tocHost.replaceChildren(
                h('div', { class: `${MONO_PLUM} flex items-center justify-between` }, 'In this guide', h('span', { class: MONO_SOFT, text: String(items.length) })),
                h('nav', { 'aria-label': 'In this guide' },
                    h('ol', { class: 'mt-[14px] list-none border-t border-[var(--ink)]' },
                        items.length ? items.map((item, index) => {
                            const on = item.id === activeId;
                            return h('li', null, h('a', {
                                href: `#${item.id}`,
                                'data-toc': item.id,
                                class: `relative grid gap-[4px] border-b border-[var(--line)] py-[11px] ${SANS} text-[14px] leading-[18.9px] ${on
                                    ? 'grid-cols-[30px_198px] pl-[18px] text-[color:var(--ink)] before:absolute before:left-0 before:top-1/2 before:h-[2px] before:w-[10px] before:-translate-y-1/2 before:bg-[var(--gold)]'
                                    : 'grid-cols-[30px_216px] text-[color:var(--muted)]'}`,
                            },
                            h('span', { class: `pt-[2px] text-[11px] font-semibold leading-[14.85px] tracking-[0.88px] ${on ? 'text-[color:var(--gold-deep)]' : 'text-[color:var(--muted)]'}`, text: pad(index + 1) }),
                            h('span', { text: item.label })));
                        }) : (preview ? null : h('li', { class: `${SANS} py-[11px] text-[13px] text-[color:var(--muted)]`, text: 'Sections you add appear here.' })))));
        }

        function renderLeftCta() {
            const field = (key) => `left_cta_section[${key}]`;
            const hasContent = ['title', 'text', 'button', 'href'].some((key) => valueOf(field(key)).trim() !== '');
            if (!control(field('title')) || (preview && !hasContent)) return null;

            const buttonClass = `${SANS} flex min-h-[48px] items-center justify-center rounded-[5px] bg-[var(--gold)] px-[16px] py-[13px] text-center text-[12px] font-semibold uppercase leading-[16.2px] tracking-[1.6px] text-white`;
            const buttonLabel = bound(field('button'), 'span', 'contents', { placeholder: 'Button label', single: true, inline: true, max: 100 });
            const buttonHref = bound(field('href'), 'div', '', { placeholder: 'Link, e.g. /design-studio', single: true, href: true, label: 'Left CTA link', max: 2048 });

            return h('div', { class: `relative flex flex-col gap-[12px] rounded-[16px] bg-[var(--sand)] p-[22px]${preview ? '' : ' bve-hoverable'}` },
                preview ? null : h('span', { class: 'bve-chip absolute -top-[10px] right-[12px]', text: 'Fixed left CTA' }),
                bound(field('title'), 'strong', `${SANS} text-[18px] font-semibold leading-[23.4px] text-[color:var(--ink)]`, { placeholder: 'CTA title', noNewline: true, max: 200 }),
                bound(field('text'), 'p', `${SANS} text-[14px] font-normal leading-[21px] text-[color:var(--muted)]`, { placeholder: 'Short supporting text', max: 2000 }),
                goldButton(buttonClass,
                    { value: valueOf(field('button')), field: buttonLabel },
                    { value: valueOf(field('href')), field: buttonHref },
                    true));
        }

        /* Sources are the rows of the "Sources" card (article-layout-fields partial); the canvas edits those inputs. */
        function sourceRows() {
            const list = document.getElementById('blog-sources-list');
            if (!list) return [];
            return Array.from(list.querySelectorAll('[data-source-row]')).map((row) => ({
                row,
                title: row.querySelector('input[name$="[title]"]'),
                href: row.querySelector('input[name$="[href]"]'),
            }));
        }

        function filledSources() {
            return sourceRows().filter((source) => str(source.title && source.title.value).trim() || str(source.href && source.href.value).trim());
        }

        function renderSources() {
            if (!sourcesHost) return;
            const list = document.getElementById('blog-sources-list');
            const rows = preview ? filledSources() : sourceRows();
            if (!list || (preview && !rows.length)) {
                sourcesHost.replaceChildren();
                return;
            }

            const itemClass = `${SANS} grid grid-cols-[44px_minmax(0,1fr)_20px] items-center gap-[8px] border-b border-[var(--line)] py-[14px] text-[15.5px] leading-[22.475px] text-[color:var(--ink)]`;
            const number = (index) => h('span', { class: 'text-[11px] font-semibold leading-[15.95px] tracking-[0.88px] text-[color:var(--muted)]', text: pad(index + 1) });

            const items = rows.map((source, index) => {
                if (preview) {
                    return h('li', null, h('a', { href: '#', class: itemClass },
                        number(index), h('span', { text: source.title ? source.title.value : '' }), icon('external', 'h-[14px] w-[14px]')));
                }
                const titleField = editor(source.title ? source.title.value : '', (value) => {
                    if (source.title) source.title.value = value;
                    renderToc();
                }, { placeholder: 'Source title', noNewline: true, max: 500 });
                const hrefField = editor(source.href ? source.href.value : '', (value) => {
                    if (source.href) source.href.value = value;
                    renderToc();
                }, { placeholder: 'https://example.com/reference', single: true, href: true, label: 'Source link', max: 2048 });
                const removeButton = source.row.querySelector('[data-remove-source]');
                return h('li', { class: `${itemClass} bve-item` },
                    number(index),
                    h('div', { class: 'flex flex-col gap-[2px]' }, titleField, hrefField),
                    icon('external', 'h-[14px] w-[14px]'),
                    h('div', { class: 'bve-tools bve-tools-item' },
                        toolButton('trash', 'Remove source', () => { if (removeButton) removeButton.click(); }, { danger: true })));
            });

            sourcesHost.replaceChildren(h('section', { class: 'flex flex-col gap-[22px]', 'data-anchor': 'sources' },
                secLabel(h('h2', { class: MONO_PLUM, text: 'Sources' }), h('span', { class: MONO_SOFT, text: `${rows.length} references` })),
                rows.length
                    ? h('ol', { class: 'list-none border-t border-[var(--ink)]' }, items)
                    : h('p', { class: 'bve-note', text: 'No sources yet. Add the references this guide cites - they are listed at the end of the article.' }),
                preview ? null : h('div', null, addButton('Add source', () => {
                    const add = document.getElementById('blog-add-source');
                    if (!add) return;
                    focusNewSource = true;
                    add.click();
                }))));
            if (!nativeFieldSizing) requestAnimationFrame(() => sourcesHost.querySelectorAll('textarea.bve-edit').forEach(autogrow));
        }

        function renderAuthor() {
            const hasAuthor = valueOf('author_name') || valueOf('author_about') || authorSrc;
            if (!control('author_name') || (preview && !hasAuthor)) return null;

            const picker = control('author_image');
            const avatar = h('div', { class: `relative h-[64px] w-[64px] overflow-hidden rounded-[50%]${preview ? '' : ' bve-media'}` });
            live(() => {
                avatar.replaceChildren(...[
                    authorSrc
                        ? h('img', { src: authorSrc, alt: valueOf('author_name'), class: 'h-[64px] w-[64px] rounded-[50%] object-cover' })
                        : h('span', {
                            class: `${SANS} grid h-[64px] w-[64px] place-items-center rounded-[50%] bg-[var(--ink)] text-[24px] font-semibold text-[color:var(--cream)]`,
                            text: (valueOf('author_name') || 'T').charAt(0),
                        }),
                    !preview && picker ? mediaOverlay('Change', () => picker.click()) : null,
                ].filter(Boolean));
            });

            return h('section', { class: 'grid grid-cols-[64px_minmax(0,1fr)] gap-[20px] border-t border-[var(--ink)] pt-[24px]' },
                avatar,
                h('div', null,
                    h('p', { class: `${SANS} text-[16px] font-semibold uppercase leading-[25.6px] tracking-[2.4px] text-[color:var(--muted)]`, text: 'About the author · Gemologists and bench jewellers' }),
                    bound('author_name', 'h2', `${SANS} mt-[6px] text-[20px] font-semibold text-[color:var(--ink)]`, { placeholder: 'Author name', noNewline: true, max: 255 }),
                    bound('author_about', 'p', `${SANS} mt-[8px] text-[16px] font-normal leading-[25.6px] text-[color:var(--muted)]`, { placeholder: 'A sentence or two about the author', max: 3000 })));
        }

        function renderCitation() {
            if (!control('citation_text')) return null;
            const citation = bound('citation_text', 'p', `${SANS} text-[14.5px] font-normal leading-[22.475px] text-[color:var(--ink)]`,
                { fallback: defaultCitation, max: 3000, label: 'Citation text' });
            live(() => {
                const field = citation && citation.querySelector('.bve-edit');
                if (field) field.placeholder = `${defaultCitation()}  (default - type to override)`;
            });
            return h('section', { class: 'flex flex-col gap-[12px] rounded-[16px] bg-[var(--sand)] px-[24px] py-[22px]' },
                h('div', { class: 'flex items-center justify-between gap-[16px]' },
                    h('h2', { class: MONO_PLUM, text: 'Cite this guide' }),
                    h('span', { class: `${SANS} inline-flex h-[38px] items-center rounded-[5px] border-[1px] border-[var(--ink)] px-[18px] text-center text-[11px] font-semibold uppercase tracking-[1.6px] text-[color:var(--ink)]`, text: 'Copy citation' })),
                citation);
        }

        function renderKeepReading() {
            const skeleton = () => h('div', { class: 'flex flex-col gap-[10px]' },
                h('div', { class: 'mb-[8px] aspect-[4/3] rounded-[16px] bg-[var(--sand)]' }),
                h('div', { class: 'h-[11px] w-[40%] rounded-[4px] bg-[var(--line)]' }),
                h('div', { class: 'h-[26px] w-[85%] rounded-[4px] bg-[var(--line)]' }),
                h('div', { class: 'h-[14px] w-[70%] rounded-[4px] bg-[var(--line)]' }));
            return h('section', { class: 'pb-[120px]' },
                h('div', { class: 'mx-auto w-[1168px] px-[40px]' },
                    h('div', { class: 'relative mb-[40px] flex items-center justify-between gap-[16px] border-t border-[var(--ink)] pt-[13px]' },
                        h('h2', { class: MONO_PLUM, text: 'Keep reading' }),
                        h('a', { href: '#', class: ULINK, text: 'The Journal →' })),
                    h('div', { class: 'grid grid-cols-3 gap-[24px]' }, skeleton(), skeleton(), skeleton()),
                    h('p', { class: `${SANS} mt-[18px] text-[13px] text-[color:var(--muted)]`, text: 'Related guides are filled in automatically from the Journal.' })));
        }

        function renderMain() {
            const main = h('div', { class: 'flex w-[720px] flex-col gap-[72px]' });

            if (mode() !== 'cms') {
                if (!preview) {
                    main.append(h('div', { class: 'bve-note' },
                        h('strong', { text: 'Rich-text (legacy) mode. ' }),
                        'The body comes from the rich-text editor below this card. The Journal article page only renders visual sections, '
                        + 'so switch to “Visual sections” to build the body here.'));
                }
            } else if (!sections.length) {
                if (!preview) {
                    main.append(h('button', { type: 'button', class: 'bve-add is-strong', onClick: addSection },
                        icon('plus', 'h-[16px] w-[16px]'), 'Start the article: add the first section'));
                }
            } else {
                sections.forEach((section, index) => main.append(renderSection(section, index)));
                if (!preview) {
                    main.append(h('button', { type: 'button', class: 'bve-add', onClick: addSection }, icon('plus', 'h-[14px] w-[14px]'), 'Add section'));
                }
            }

            sourcesHost = h('div', { class: 'contents' });
            appendChildren(main, [sourcesHost, renderAuthor(), renderCitation()]);
            return main;
        }

        function render() {
            closePalette();
            bindings = [];
            liveUpdaters = [];
            tocHost = h('div', { class: 'flex flex-col' });

            const page = h('div', {
                class: `bve-page ${SANS} relative flex flex-col items-center bg-[var(--cream)] text-[color:var(--ink)] antialiased`,
                style: TOKENS,
            },
            h('main', { class: 'w-full bg-[var(--cream)]' },
                h('article', null,
                    renderHeader(),
                    h('div', { class: 'mx-auto w-[1168px] px-[40px]' },
                        h('div', { class: 'grid grid-cols-[250px_720px] justify-between gap-[80px] pb-[112px] pt-[96px]' },
                            h('aside', { class: 'sticky top-[24px] flex flex-col gap-[28px] self-start' }, tocHost, renderLeftCta()),
                            renderMain()))),
                renderKeepReading()));

            canvas.replaceChildren(page);
            renderSources();
            renderToc();
            refreshLive();
            commit();
            undoButton.disabled = history.length === 0;
            growAll();
            applyPendingFocus();
        }

        function growAll() {
            if (nativeFieldSizing) return;
            requestAnimationFrame(() => canvas.querySelectorAll('textarea.bve-edit').forEach(autogrow));
        }

        /* ------------------------------------------------------------------ */
        /* Toolbar, zoom, mode                                                 */
        /* ------------------------------------------------------------------ */
        function applyZoom() {
            const available = viewport.clientWidth;
            const scale = fit && available > 0 ? Math.min(1, available / PAGE_WIDTH) : 1;
            canvas.style.zoom = zoomSupported ? String(scale) : '';
            root.classList.toggle('is-actual', !fit || !zoomSupported);
            growAll();
        }

        function setFullscreen(on) {
            root.classList.toggle('is-fullscreen', on);
            document.body.classList.toggle('bve-lock', on);
            fullscreenButton.textContent = on ? 'Exit full screen' : 'Full screen';
            applyZoom();
        }

        function setMode() {
            const current = mode();
            const legacyPanel = document.getElementById('blog-legacy-panel');
            if (legacyPanel) legacyPanel.classList.toggle('d-none', current !== 'legacy');
            const content = document.getElementById('editor');
            if (content) {
                content.required = current === 'legacy';
                content.disabled = current === 'cms';
            }
        }

        root.querySelectorAll('[data-bve-view]').forEach((button) => button.addEventListener('click', () => {
            preview = button.dataset.bveView === 'preview';
            root.classList.toggle('is-preview', preview);
            root.querySelectorAll('[data-bve-view]').forEach((other) => other.classList.toggle('is-active', other === button));
            render();
        }));

        root.querySelectorAll('[data-bve-zoom]').forEach((button) => {
            if (!zoomSupported && button.dataset.bveZoom === 'fit') button.disabled = true;
            button.classList.toggle('is-active', (button.dataset.bveZoom === 'fit') === fit);
            button.addEventListener('click', () => {
                fit = button.dataset.bveZoom === 'fit';
                root.querySelectorAll('[data-bve-zoom]').forEach((other) => other.classList.toggle('is-active', other === button));
                applyZoom();
            });
        });

        undoButton.addEventListener('click', undo);
        fullscreenButton.addEventListener('click', () => setFullscreen(!root.classList.contains('is-fullscreen')));

        form.querySelectorAll('input[name="content_mode"]').forEach((radio) => radio.addEventListener('change', () => {
            setMode();
            render();
        }));

        /* ---------- canvas-level events ---------- */
        canvas.addEventListener('click', (event) => {
            const tocLink = event.target.closest('[data-toc]');
            const link = event.target.closest('a');
            if (link) event.preventDefault();
            if (tocLink) {
                activeId = tocLink.dataset.toc;
                const target = canvas.querySelector(`[data-anchor="${CSS.escape(activeId)}"]`);
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                renderToc();
            }
        });

        canvas.addEventListener('focusin', (event) => {
            const section = event.target.closest('[data-anchor]');
            if (section && section.dataset.anchor !== activeId && !event.target.closest('aside')) {
                activeId = section.dataset.anchor;
                renderToc();
            }
        });

        document.addEventListener('click', (event) => {
            if (palette && palette.parentElement && !palette.parentElement.contains(event.target)) closePalette();
        });

        root.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                if (palette) closePalette();
                else if (root.classList.contains('is-fullscreen')) setFullscreen(false);
                return;
            }
            const inField = /^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName);
            if ((event.ctrlKey || event.metaKey) && !event.shiftKey && event.key.toLowerCase() === 'z' && !inField) {
                event.preventDefault();
                undo();
            }
        });

        /* ---------- keep the canvas in step with the regular form fields ---------- */
        function onFormField(event) {
            const target = event.target;
            if (!target || root.contains(target)) return;

            if (target.name === 'thumbnail' && event.type === 'change') {
                readImageFile(target, (src) => {
                    coverSrc = src || config.thumbnailUrl || '';
                    refreshLive();
                });
                return;
            }
            if (target.name === 'author_image' && event.type === 'change') {
                readImageFile(target, (src) => {
                    authorSrc = src || config.authorImageUrl || '';
                    refreshLive();
                });
                return;
            }
            if (target.closest('#blog-sources-list')) {
                renderSources();
                renderToc();
                return;
            }
            if (target.name) {
                syncBindings(target.name, null);
                refreshLive();
                // Optional blocks (left CTA, author) appear/disappear in preview as their fields fill in.
                if (preview) render();
            }
        }
        form.addEventListener('input', onFormField);
        form.addEventListener('change', onFormField);

        const sourcesList = document.getElementById('blog-sources-list');
        if (sourcesList && 'MutationObserver' in window) {
            new MutationObserver(() => {
                renderSources();
                renderToc();
                if (focusNewSource) {
                    focusNewSource = false;
                    const fields = sourcesHost.querySelectorAll('li .bve-edit');
                    const last = fields[fields.length - 2];
                    if (last) last.focus();
                }
            }).observe(sourcesList, { childList: true });
        }

        form.addEventListener('submit', commit);

        if ('ResizeObserver' in window) new ResizeObserver(() => applyZoom()).observe(viewport);
        else window.addEventListener('resize', applyZoom);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(growAll);

        setMode();
        render();
        applyZoom();
    }

    function init() {
        const root = document.getElementById('blog-visual-editor');
        const configEl = document.getElementById('blog-visual-editor-config');
        const sectionsInput = document.getElementById('blog-cms-sections');
        const form = root ? root.closest('form') : null;
        if (!root || !configEl || !sectionsInput || !form) return;

        let config;
        try {
            config = JSON.parse(configEl.textContent);
        } catch (error) {
            console.error('Blog visual editor: invalid config.', error);
            return;
        }
        createEditor(root, form, sectionsInput, config);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
