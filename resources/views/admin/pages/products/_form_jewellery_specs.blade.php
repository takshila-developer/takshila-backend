<h6 class="font-weight-bold mb-3 mt-4 pt-3 border-top">Jewellery specifications</h6>

<div class="form-group mb-4">
    <label class="d-block mb-2">Metal type</label>
    <div class="d-flex flex-wrap" style="gap: 1rem;">
        @foreach (['gold', 'silver'] as $metal)
            <label class="mb-0">
                <input type="radio" name="metalType" value="{{ $metal }}" class="jewellery-field"
                    {{ old('metalType', $meta['metalType'] ?? 'gold') === $metal ? 'checked' : '' }}>
                {{ ucfirst($metal) }}
            </label>
        @endforeach
    </div>
</div>

<div id="gold-options" class="form-row mb-4">
    <div class="form-group col-md-6">
        <label>Gold type</label>
        <select name="goldType" class="form-control jewellery-field">
            @foreach (['rose', 'yellow', 'white'] as $g)
                <option value="{{ $g }}" @selected(old('goldType', $meta['goldType'] ?? 'rose') === $g)>{{ ucfirst($g) }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-6">
        <label>Karat</label>
        <select name="goldKarat" class="form-control jewellery-field">
            @foreach (['10K', '14K', '18K'] as $k)
                <option value="{{ $k }}" @selected(old('goldKarat', $meta['goldKarat'] ?? '14K') === $k)>{{ $k }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="form-group mb-4" id="ring-size-group">
    <label>Ring size</label>
    <select name="ringSize" class="form-control jewellery-field" style="max-width: 12rem;">
        @for ($size = 3; $size <= 13; $size += 0.5)
            <option value="{{ number_format($size, 1, '.', '') }}" @selected((float) old('ringSize', $meta['ringSize'] ?? 7) === (float) $size)>{{ number_format($size, 1) }}</option>
        @endfor
    </select>
</div>

<div class="form-group mb-4 d-none" id="weight-group">
    <label>Weight (grams)</label>
    <input type="number" step="0.01" min="0" name="weight" class="form-control jewellery-field" style="max-width: 12rem;"
           value="{{ old('weight', $meta['weight'] ?? 7) }}">
</div>

<div class="form-group mb-4 d-none" id="length-group">
    <label>Length (inches)</label>
    <input type="number" step="0.1" min="0" name="lengthInches" class="form-control jewellery-field" style="max-width: 12rem;"
           value="{{ old('lengthInches', $meta['lengthInches'] ?? 18) }}">
</div>

<h6 class="font-weight-bold mb-3 mt-2">Stone options</h6>
<div class="form-group mb-3">
    <label class="d-block mb-2">Stone type</label>
    <div class="d-flex flex-wrap" style="gap: 1rem;">
        @foreach (['diamond', 'moissanite'] as $stone)
            <label class="mb-0">
                <input type="radio" name="stoneType" value="{{ $stone }}" class="jewellery-field jewellery-stone-type"
                    {{ $jewelleryStoneType === $stone ? 'checked' : '' }}>
                {{ ucfirst($stone) }}
            </label>
        @endforeach
    </div>
</div>

<div class="form-row mb-3">
    <div class="form-group col-md-6 mb-0">
        <label for="diamondShape">Shape</label>
        <select name="diamondShape" id="diamondShape" class="form-control jewellery-field">
            @if ($jewelleryShape && ! in_array($jewelleryShape, $diamondShapes, true))
                <option value="{{ $jewelleryShape }}" selected>{{ $jewelleryShape }}</option>
            @endif
            @foreach ($diamondShapes as $shapeName)
                <option value="{{ $shapeName }}" @selected($jewelleryShape === $shapeName)>{{ $shapeName }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-6 mb-0 {{ $jewelleryStoneType === 'diamond' ? '' : 'd-none' }}" id="quality-group">
        <label for="quality">Quality</label>
        @php $q = old('quality', $meta['quality'] ?? 'good'); @endphp
        <select name="quality" id="quality" class="form-control jewellery-field">
            <option value="good" @selected($q === 'good')>Good</option>
            <option value="premium" @selected($q === 'premium')>Premium</option>
            <option value="excellent" @selected($q === 'excellent')>Excellent</option>
        </select>
    </div>
</div>

<div class="form-row mb-3" id="carat-fields-row">
    <div class="form-group col-md-4 mb-0">
        <label for="centerStoneCarat" id="center-carat-label">Center carat</label>
        <input type="number" step="0.01" min="0" name="centerStoneCarat" id="centerStoneCarat"
               class="form-control jewellery-field"
               value="{{ old('centerStoneCarat', $meta['centerStoneCarat'] ?? 1) }}">
    </div>
    <div class="form-group col-md-4 mb-0" id="side-stones-wrap">
        <label for="hasSideStones">Side stones</label>
        <select id="hasSideStones" class="form-control jewellery-field">
            <option value="no" @selected(! $jewelleryHasSideStones)>No</option>
            <option value="yes" @selected($jewelleryHasSideStones)>Yes</option>
        </select>
    </div>
    <div class="form-group col-md-4 mb-0" id="side-carat-wrap">
        <label for="sideStoneCarat">Side carat</label>
        <input type="number" step="0.01" min="0" name="sideStoneCarat" id="sideStoneCarat"
               class="form-control jewellery-field"
               value="{{ old('sideStoneCarat', $meta['sideStoneCarat'] ?? 0) }}"
               {{ $jewelleryHasSideStones ? '' : 'disabled' }}>
    </div>
</div>

<div class="form-group mb-0">
    <label>Royalties</label>
    <input type="number" step="0.01" min="0" name="royalties" class="form-control jewellery-field" style="max-width: 12rem;"
           value="{{ old('royalties', $meta['royalties'] ?? 0) }}">
</div>
