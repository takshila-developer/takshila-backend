@php
    if (is_string($initialSections)) {
        $decodedSections = json_decode($initialSections, true);
        $initialSections = is_array($decodedSections) ? $decodedSections : [];
    }
    $initialSections = is_array($initialSections) ? $initialSections : [];
@endphp

<div class="card border mb-3">
    <div class="card-header">
        <strong class="text-dark">Content editor</strong>
        <small class="text-muted d-block">Build structured sections and blocks, or continue with the rich-text editor.</small>
    </div>
    <div class="card-body">
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="content_mode" id="content_mode_cms" value="cms"
                {{ $contentMode === 'cms' ? 'checked' : '' }}>
            <label class="form-check-label" for="content_mode_cms">Structured CMS</label>
        </div>
        <div class="form-check form-check-inline mb-3">
            <input class="form-check-input" type="radio" name="content_mode" id="content_mode_legacy" value="legacy"
                {{ $contentMode === 'legacy' ? 'checked' : '' }}>
            <label class="form-check-label" for="content_mode_legacy">Rich-text editor</label>
        </div>

        <div id="blog-cms-panel">
            <input type="hidden" name="sections" id="blog-cms-sections" value="{{ json_encode($initialSections) }}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Sections and blocks</h5>
            </div>
            <div id="blog-cms-sections-list"></div>
            <div class="border-top mt-3 pt-3 d-flex justify-content-end">
                <button type="button" class="btn btn-sm btn-outline-primary" id="blog-cms-add-section">Add section</button>
            </div>
            @error('sections')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
            <p class="text-muted small mb-0">Text fields support <code>**bold**</code>, <code>*italic*</code>, and <code>[link](https://…)</code>.</p>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('blogForm');
    const list = document.getElementById('blog-cms-sections-list');
    const sectionsInput = document.getElementById('blog-cms-sections');
    const cmsPanel = document.getElementById('blog-cms-panel');
    const legacyPanel = document.getElementById('blog-legacy-panel');
    if (!form || !list || !sectionsInput || !cmsPanel || !legacyPanel) return;

    const typeLabels = {
        text: 'Text',
        highlight: 'Highlighted text',
        list: 'List',
        table: 'Table',
        faq: 'FAQ',
        terms: 'Terms used',
        cta: 'Right section CTA'
    };
    const defaults = {
        text: { type: 'text', body: '' },
        highlight: { type: 'highlight', variant: 'quote', label: '', body: '', is_excerpt: false },
        list: { type: 'list', style: 'bullets', title: '', items: [{ title: '', body: '' }] },
        table: { type: 'table', caption: '', note: '', columns: ['', ''], rows: [['', '']] },
        faq: { type: 'faq', title: 'Frequently asked questions', items: [{ q: '', a: '' }] },
        terms: { type: 'terms', title: 'Terms used in this guide', items: [{ term: '', definition: '' }] },
        cta: { type: 'cta', title: '', text: '', button: '', href: '' }
    };
    const listStyles = {
        bullets: 'Bullets',
        numbered: 'Numbered',
        takeaways: 'Key takeaways',
        steps: 'Steps'
    };

    let sections = @json($initialSections);
    if (!Array.isArray(sections)) sections = [];
    sections = sections.filter(section => section && typeof section === 'object').map(section => {
        if (section.type === 'cta') {
            return {
                type: 'content',
                title: '',
                anchor: section.anchor || '',
                show_heading: false,
                numbered: false,
                blocks: [{
                    type: 'cta',
                    title: section.title || '',
                    text: section.text || '',
                    button: section.button || '',
                    href: section.href || ''
                }]
            };
        }

        const blocks = Array.isArray(section.blocks)
            ? section.blocks
                .filter(block => block && typeof block === 'object' && Object.prototype.hasOwnProperty.call(typeLabels, block.type))
                .map(block => block.type === 'cta'
                    ? {
                        ...block,
                        title: block.title || '',
                        text: block.text || '',
                        button: block.button || '',
                        href: block.href || ''
                    }
                    : {
                        ...block,
                        items: Array.isArray(block.items) ? block.items.filter(item => item && typeof item === 'object') : [],
                        columns: Array.isArray(block.columns) ? block.columns : [],
                        rows: Array.isArray(block.rows) ? block.rows.filter(Array.isArray) : []
                    })
            : [];

        return {
            type: 'content',
            title: section.title || '',
            anchor: section.anchor || '',
            show_heading: section.show_heading !== false,
            numbered: Boolean(section.numbered),
            blocks
        };
    }).filter(Boolean);

    function syncInput() {
        sectionsInput.value = JSON.stringify(sections);
    }

    function make(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    }

    function button(parent, text, action, className) {
        const element = make('button', className || 'btn btn-sm btn-outline-secondary mr-1 mb-1', text);
        element.type = 'button';
        element.addEventListener('click', action);
        parent.appendChild(element);
        return element;
    }

    function field(parent, labelText, value, onChange, multiline) {
        const wrapper = make('div', 'form-group mb-2');
        const label = make('label', 'form-label', labelText);
        const control = make(multiline ? 'textarea' : 'input', 'form-control');
        if (multiline) {
            control.rows = 3;
            control.value = value || '';
        } else {
            control.type = 'text';
            control.value = value || '';
        }
        control.addEventListener('input', () => onChange(control.value));
        wrapper.append(label, control);
        parent.appendChild(wrapper);
    }

    function selectField(parent, labelText, value, options, onChange) {
        const wrapper = make('div', 'form-group mb-2');
        const label = make('label', 'form-label', labelText);
        const select = make('select', 'form-control');
        Object.entries(options).forEach(([optionValue, optionLabel]) => {
            const option = make('option', '', optionLabel);
            option.value = optionValue;
            option.selected = optionValue === value;
            select.appendChild(option);
        });
        select.addEventListener('change', () => onChange(select.value));
        wrapper.append(label, select);
        parent.appendChild(wrapper);
    }

    function checkbox(parent, labelText, checked, onChange) {
        const wrapper = make('div', 'form-check form-check-inline');
        const input = make('input', 'form-check-input');
        input.type = 'checkbox';
        input.checked = Boolean(checked);
        input.addEventListener('change', () => onChange(input.checked));
        wrapper.append(input, make('label', 'form-check-label', labelText));
        parent.appendChild(wrapper);
    }

    function move(items, index, direction) {
        const next = index + direction;
        if (next < 0 || next >= items.length) return;
        [items[index], items[next]] = [items[next], items[index]];
        render();
    }

    function renderBlock(parent, block, sectionIndex, blockIndex) {
        const card = make('div', 'card border mb-2');
        const header = make('div', 'card-header py-2 d-flex justify-content-between align-items-center');
        header.appendChild(make('strong', 'small', typeLabels[block.type] || 'Block'));
        const controls = make('div', '');
        button(controls, 'Up', () => move(sections[sectionIndex].blocks, blockIndex, -1));
        button(controls, 'Down', () => move(sections[sectionIndex].blocks, blockIndex, 1));
        button(controls, 'Remove', () => {
            sections[sectionIndex].blocks.splice(blockIndex, 1);
            render();
        }, 'btn btn-sm btn-outline-danger mb-1');
        header.appendChild(controls);
        card.appendChild(header);
        const body = make('div', 'card-body py-2');
        card.appendChild(body);

        if (block.type === 'text') {
            field(body, 'Body', block.body, value => { block.body = value; syncInput(); }, true);
        } else if (block.type === 'highlight') {
            selectField(body, 'Style', block.variant, { quote: 'Blockquote', box: 'Answer box' }, value => {
                block.variant = value;
                render();
            });
            if (block.variant === 'box') field(body, 'Label', block.label, value => { block.label = value; syncInput(); });
            if (block.variant === 'box') {
                checkbox(body, 'Use this answer box as the blog excerpt', block.is_excerpt, value => {
                    block.is_excerpt = value;
                    syncInput();
                });
            }
            field(body, 'Text', block.body, value => { block.body = value; syncInput(); }, true);
        } else if (block.type === 'list') {
            selectField(body, 'List style', block.style, listStyles, value => {
                block.style = value;
                render();
            });
            if (block.style === 'takeaways') field(body, 'Heading', block.title, value => { block.title = value; syncInput(); });
            block.items = Array.isArray(block.items) ? block.items : [];
            block.items.forEach((item, itemIndex) => {
                const itemCard = make('div', 'border rounded p-2 mb-2');
                if (block.style === 'steps') field(itemCard, 'Step title', item.title, value => { item.title = value; syncInput(); });
                field(itemCard, block.style === 'steps' ? 'Description' : 'Point', item.body, value => { item.body = value; syncInput(); }, true);
                button(itemCard, 'Up', () => move(block.items, itemIndex, -1));
                button(itemCard, 'Down', () => move(block.items, itemIndex, 1));
                button(itemCard, 'Remove item', () => {
                    block.items.splice(itemIndex, 1);
                    render();
                }, 'btn btn-sm btn-outline-danger mr-1 mb-1');
                body.appendChild(itemCard);
            });
            button(body, 'Add item', () => {
                block.items.push({ title: '', body: '' });
                render();
            }, 'btn btn-sm btn-outline-primary');
        } else if (block.type === 'table') {
            field(body, 'Caption', block.caption, value => { block.caption = value; syncInput(); });
            field(body, 'Note', block.note, value => { block.note = value; syncInput(); });
            block.columns = Array.isArray(block.columns) ? block.columns : [];
            block.rows = Array.isArray(block.rows) ? block.rows : [];
            block.columns.forEach((column, columnIndex) => {
                field(body, 'Column ' + (columnIndex + 1), column, value => { block.columns[columnIndex] = value; syncInput(); });
                if (block.columns.length > 1) {
                    button(body, 'Remove column ' + (columnIndex + 1), () => {
                        block.columns.splice(columnIndex, 1);
                        block.rows.forEach(row => row.splice(columnIndex, 1));
                        render();
                    }, 'btn btn-sm btn-outline-danger mr-1 mb-1');
                }
            });
            block.rows.forEach((row, rowIndex) => {
                const rowCard = make('div', 'border rounded p-2 mb-2');
                block.columns.forEach((column, columnIndex) => {
                    field(rowCard, 'Row ' + (rowIndex + 1) + ', column ' + (columnIndex + 1), row[columnIndex], value => {
                        row[columnIndex] = value;
                        syncInput();
                    });
                });
                button(rowCard, 'Up', () => move(block.rows, rowIndex, -1));
                button(rowCard, 'Down', () => move(block.rows, rowIndex, 1));
                button(rowCard, 'Remove row', () => {
                    block.rows.splice(rowIndex, 1);
                    render();
                }, 'btn btn-sm btn-outline-danger mr-1 mb-1');
                body.appendChild(rowCard);
            });
            button(body, 'Add row', () => {
                block.rows.push(block.columns.map(() => ''));
                render();
            }, 'btn btn-sm btn-outline-primary mr-1');
            button(body, 'Add column', () => {
                block.columns.push('');
                block.rows.forEach(row => row.push(''));
                render();
            }, 'btn btn-sm btn-outline-primary');
        } else if (block.type === 'faq') {
            field(body, 'Heading', block.title, value => { block.title = value; syncInput(); });
            block.items = Array.isArray(block.items) ? block.items : [];
            block.items.forEach((item, itemIndex) => {
                const itemCard = make('div', 'border rounded p-2 mb-2');
                field(itemCard, 'Question', item.q, value => { item.q = value; syncInput(); });
                field(itemCard, 'Answer', item.a, value => { item.a = value; syncInput(); }, true);
                button(itemCard, 'Up', () => move(block.items, itemIndex, -1));
                button(itemCard, 'Down', () => move(block.items, itemIndex, 1));
                button(itemCard, 'Remove question', () => {
                    block.items.splice(itemIndex, 1);
                    render();
                }, 'btn btn-sm btn-outline-danger mr-1 mb-1');
                body.appendChild(itemCard);
            });
            button(body, 'Add question', () => {
                block.items.push({ q: '', a: '' });
                render();
            }, 'btn btn-sm btn-outline-primary');
        } else if (block.type === 'terms') {
            field(body, 'Heading', block.title, value => { block.title = value; syncInput(); });
            block.items = Array.isArray(block.items) ? block.items : [];
            block.items.forEach((item, itemIndex) => {
                const itemCard = make('div', 'border rounded p-2 mb-2');
                field(itemCard, 'Term', item.term, value => { item.term = value; syncInput(); });
                field(itemCard, 'Definition', item.definition, value => { item.definition = value; syncInput(); }, true);
                button(itemCard, 'Up', () => move(block.items, itemIndex, -1));
                button(itemCard, 'Down', () => move(block.items, itemIndex, 1));
                button(itemCard, 'Remove term', () => {
                    block.items.splice(itemIndex, 1);
                    render();
                }, 'btn btn-sm btn-outline-danger mr-1 mb-1');
                body.appendChild(itemCard);
            });
            button(body, 'Add term', () => {
                block.items.push({ term: '', definition: '' });
                render();
            }, 'btn btn-sm btn-outline-primary');
        } else if (block.type === 'cta') {
            field(body, 'Title', block.title, value => { block.title = value; syncInput(); });
            field(body, 'Text', block.text, value => { block.text = value; syncInput(); }, true);
            field(body, 'Button', block.button, value => { block.button = value; syncInput(); });
            field(body, 'Button href', block.href, value => { block.href = value; syncInput(); });
        }

        parent.appendChild(card);
    }

    function render() {
        list.replaceChildren();
        sections.forEach((section, sectionIndex) => {
            const card = make('div', 'card border mb-3');
            const body = make('div', 'card-body');
            const sectionControls = make('div', 'd-flex justify-content-between align-items-center mb-3');
            sectionControls.appendChild(make('strong', 'text-dark', 'Content section'));
            const sectionActions = make('div', '');
            button(sectionActions, 'Move up', () => move(sections, sectionIndex, -1));
            button(sectionActions, 'Move down', () => move(sections, sectionIndex, 1));
            button(sectionActions, 'Remove', () => {
                sections.splice(sectionIndex, 1);
                render();
            }, 'btn btn-sm btn-outline-danger mr-1 mb-1');
            sectionControls.appendChild(sectionActions);
            body.appendChild(sectionControls);

            field(body, 'Section title', section.title, value => { section.title = value; syncInput(); });
            field(body, 'Anchor (optional)', section.anchor, value => { section.anchor = value; syncInput(); });
            checkbox(body, 'Show title as heading', section.show_heading, value => {
                section.show_heading = value;
                syncInput();
            });
            checkbox(body, 'Number this section as a question', section.numbered, value => {
                section.numbered = value;
                syncInput();
            });

            const blocks = make('div', 'border-top mt-3 pt-3');
            (section.blocks || []).forEach((block, blockIndex) => renderBlock(blocks, block, sectionIndex, blockIndex));
            Object.entries(typeLabels).forEach(([type, label]) => {
                button(blocks, 'Add ' + label, () => {
                    section.blocks.push(JSON.parse(JSON.stringify(defaults[type])));
                    render();
                }, 'btn btn-sm btn-outline-primary mr-1 mb-1');
            });
            body.appendChild(blocks);

            card.appendChild(body);
            list.appendChild(card);
        });
        syncInput();
    }

    function setMode() {
        const selectedMode = form.querySelector('input[name="content_mode"]:checked');
        const mode = selectedMode ? selectedMode.value : 'cms';
        cmsPanel.classList.toggle('d-none', mode !== 'cms');
        legacyPanel.classList.toggle('d-none', mode !== 'legacy');
        const content = document.getElementById('editor');
        if (content) {
            content.required = mode === 'legacy';
            content.disabled = mode === 'cms';
        }
    }

    form.querySelectorAll('input[name="content_mode"]').forEach(radio => radio.addEventListener('change', setMode));
    document.getElementById('blog-cms-add-section').addEventListener('click', () => {
        sections.push({ type: 'content', title: '', anchor: '', show_heading: true, numbered: false, blocks: [] });
        render();
    });
    form.addEventListener('submit', syncInput);
    render();
    setMode();
});
</script>
@endpush
