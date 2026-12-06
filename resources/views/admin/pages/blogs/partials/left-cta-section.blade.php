@php
    $leftCta = old('left_cta_section', $blog->left_cta_section ?? []);
    $leftCta = is_array($leftCta) ? $leftCta : [];
@endphp

<div class="card border mb-4">
    <div class="card-header py-2">
        <strong class="text-dark">Fixed Left CTA</strong>
        <small class="text-muted d-block">This CTA stays in the frontend's left column and is separate from the blog content.</small>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="left_cta_section[title]" class="form-control" maxlength="200" value="{{ $leftCta['title'] ?? '' }}">
        </div>
        <div class="mb-3">
            <label class="form-label">Text</label>
            <textarea name="left_cta_section[text]" class="form-control" rows="3" maxlength="2000">{{ $leftCta['text'] ?? '' }}</textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Button</label>
            <input type="text" name="left_cta_section[button]" class="form-control" maxlength="100" value="{{ $leftCta['button'] ?? '' }}">
        </div>
        <div class="mb-0">
            <label class="form-label">Button href</label>
            <input type="text" name="left_cta_section[href]" class="form-control" maxlength="2048" placeholder="/design-studio" value="{{ $leftCta['href'] ?? '' }}">
        </div>
    </div>
</div>
