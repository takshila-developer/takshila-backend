{{-- Slim, clearly-admin-chrome strip above each section: Active toggle + Save, scoped to that section's own form. --}}
<div class="cms-bar flex items-center justify-between px-4 py-1 text-[10px] font-semibold uppercase tracking-wide">
    <span>{{ $label }}</span>
    <div class="flex items-center gap-3">
        <label class="flex items-center gap-1.5 font-normal normal-case">
            <input type="checkbox" form="form-{{ $section->id }}" name="is_active" value="1" {{ $section->is_active ? 'checked' : '' }}>
            Active
        </label>
        <button type="submit" form="form-{{ $section->id }}" class="rounded bg-[#C09435] px-2 py-0.5 text-white hover:bg-[#A87A2C]">Save</button>
    </div>
</div>
