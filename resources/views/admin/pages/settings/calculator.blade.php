@extends('admin.layouts.app')

@section('content')
    @php
        $ringSizes = count($sizeWeights)
            ? array_map(fn ($s) => $s['size'], $sizeWeights)
            : ['3.0','3.5','4.0','4.5','5.0','5.5','6.0','6.5','7.0','7.5','8.0','8.5','9.0','9.5','10.0','10.5','11.0','11.5','12.0','12.5','13.0','13.5'];
        $defaultSize = in_array('7.0', $ringSizes, true) ? '7.0' : ($ringSizes[0] ?? '7.0');
        $karats = count($purityRows) ? array_column($purityRows, 'karat') : ['10K', '14K', '18K'];
    @endphp

    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h4 class="fw-bold text-dark mb-1">Price Calculator</h4>
                <p class="text-muted small mb-0">Same fields as design studio. Price updates from saved rates.</p>
            </div>
            <a href="{{ route('admin.jewelry_settings.edit_all') }}" class="btn btn-outline-secondary btn-sm">Edit rates</a>
        </div>

        <form id="pricing-calculator" data-url="{{ route('admin.jewelry_settings.calculate') }}">
            @csrf
            <input type="hidden" name="totalCaratWeight" id="calc-total-carat" value="1">

            <div class="row">
                <div class="col-lg-6">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="mb-3">Metal</h5>
                            <div class="form-group">
                                <label>Product</label>
                                <select name="useRingSize" id="calc-use-ring-size" class="form-control">
                                    <option value="1" selected>Ring</option>
                                    <option value="0">Other category</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Metal</label>
                                <select name="metalType" id="calc-metal" class="form-control">
                                    <option value="gold" selected>Gold</option>
                                    <option value="platinum">Platinum</option>
                                    <option value="silver">Silver</option>
                                </select>
                            </div>
                            <div class="form-group calc-gold-fields">
                                <label>Gold type</label>
                                <select name="goldType" id="calc-gold-type" class="form-control">
                                    <option value="yellow" selected>Yellow</option>
                                    <option value="white">White</option>
                                    <option value="rose">Rose</option>
                                </select>
                            </div>
                            <div class="form-group calc-gold-fields">
                                <label>Gold karat</label>
                                <select name="goldKarat" id="calc-gold-karat" class="form-control">
                                    @foreach ($karats as $karat)
                                        <option value="{{ $karat }}" @selected($karat === '14K')>{{ $karat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group calc-silver-fields" style="display: none;">
                                <label>Gold plating</label>
                                <select name="goldPlating" id="calc-gold-plating" class="form-control">
                                    <option value="none" selected>No plating</option>
                                    <option value="yellow">Yellow Gold plating</option>
                                    <option value="white">White Gold plating</option>
                                    <option value="rose">Rose Gold plating</option>
                                </select>
                            </div>
                            <div class="form-group calc-ring-field">
                                <label>Ring size</label>
                                <select name="ringSize" id="calc-ring-size" class="form-control">
                                    @foreach ($ringSizes as $size)
                                        <option value="{{ $size }}" @selected($size === $defaultSize)>{{ $size }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group calc-weight-field" style="display: none;">
                                <label>Weight (grams)</label>
                                <input type="number" min="0" step="0.1" name="weight" id="calc-weight" class="form-control" value="8">
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="mb-3">Stone options</h5>
                            <div class="form-group">
                                <label>Stone type</label>
                                <select name="stoneType" id="calc-stone" class="form-control">
                                    <option value="diamond" selected>Diamond</option>
                                    <option value="moissanite">Moissanite</option>
                                </select>
                            </div>
                            <div class="form-group calc-quality-field">
                                <label>Quality</label>
                                <select name="quality" id="calc-quality" class="form-control">
                                    <option value="good" selected>Good</option>
                                    <option value="premium">Premium</option>
                                    <option value="excellent">Excellent</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Center stone carat</label>
                                <input type="number" min="0" step="0.01" name="centerStoneCarat" id="center-carat" class="form-control" value="1">
                            </div>
                            <div class="form-group">
                                <label>Side stone</label>
                                <select id="side-stone" class="form-control">
                                    <option value="NO" selected>No</option>
                                    <option value="YES">Yes</option>
                                </select>
                            </div>
                            <div class="form-group calc-side-carat" style="display: none;">
                                <label>Side stone carat</label>
                                <input type="number" min="0" step="0.01" name="sideStoneCarat" id="side-carat" class="form-control" value="0">
                            </div>
                            <div class="form-group">
                                <label>Total carat weight</label>
                                <input type="number" id="total-carat-display" class="form-control" value="1.00" readonly>
                            </div>
                            <div class="form-group mb-0">
                                <label>Royalties ($)</label>
                                <input type="number" min="0" step="0.01" name="royalties" id="calc-royalties" class="form-control" value="0">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Price</span>
                                <strong>$<span id="display-price">—</span></strong>
                            </div>
                            <div class="d-flex justify-content-between text-muted">
                                <span>Commission</span>
                                <span>$<span id="display-commission">—</span></span>
                            </div>
                            <div class="text-danger small mt-2" id="calc-error" style="display: none;"></div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="mb-3">Pricing breakdown</h5>
                            <table class="table table-sm mb-0">
                                <tbody>
                                    <tr class="table-light"><th colspan="2">Raw material</th></tr>
                                    <tr><td>Stone</td><td class="text-end" data-calc="qualityCost">—</td></tr>
                                    <tr><td>Metal</td><td class="text-end" data-calc="metalCost">—</td></tr>
                                    <tr><td>Rhodium</td><td class="text-end" data-calc="rodiumCost">—</td></tr>
                                    <tr class="table-light"><th colspan="2">Crafting charges</th></tr>
                                    <tr><td>Working charges</td><td class="text-end" data-calc="workingChargesCost">—</td></tr>
                                    <tr><td>Stone setting</td><td class="text-end" data-calc="diamondSettingCost">—</td></tr>
                                    <tr class="table-light"><th colspan="2">Designer payout</th></tr>
                                    <tr><td>Royalties</td><td class="text-end" data-calc="royalties">—</td></tr>
                                    <tr><td>Commission</td><td class="text-end" data-calc="commission">—</td></tr>
                                    <tr class="table-light"><th colspan="2">Certification &amp; shipment</th></tr>
                                    <tr><td>Certification</td><td class="text-end" data-calc="certificationCost">—</td></tr>
                                    <tr><td>Shipment</td><td class="text-end" data-calc="shipmentCost">—</td></tr>
                                    <tr><td>Platform fee</td><td class="text-end" data-calc="platformFee">—</td></tr>
                                    <tr><th>Customer price</th><th class="text-end" data-calc="customerPrice">—</th></tr>
                                </tbody>
                            </table>
                            <p class="text-muted small mb-0 mt-2" id="calc-gold-weight" style="display: none;"></p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('script')
<script>
(function ($) {
    var $form = $('#pricing-calculator');
    if (!$form.length) return;
    var timer = null;

    function money(value) {
        var amount = Number(value);
        if (!isFinite(amount)) return '—';
        return '$' + amount.toFixed(2);
    }

    function totalCarat() {
        var center = Number($('#center-carat').val()) || 0;
        var side = $('#side-stone').val() === 'YES' ? (Number($('#side-carat').val()) || 0) : 0;
        return center + side;
    }

    function syncUi() {
        var isRing = $('#calc-use-ring-size').val() === '1';
        var metal = $('#calc-metal').val();
        var isGold = metal === 'gold';
        var isSilver = metal === 'silver';
        var isPlatinum = metal === 'platinum';
        var isDiamond = $('#calc-stone').val() === 'diamond';
        var sideYes = $('#side-stone').val() === 'YES';

        if (isPlatinum && $('#calc-stone').val() !== 'diamond') {
            $('#calc-stone').val('diamond');
            isDiamond = true;
        }
        $('#calc-stone option[value="moissanite"]').prop('disabled', isPlatinum);

        $('.calc-ring-field').toggle(isRing);
        $('.calc-weight-field').toggle(!isRing);
        $('.calc-gold-fields').toggle(isGold);
        $('.calc-silver-fields').toggle(isSilver);
        $('.calc-quality-field').toggle(isDiamond);
        $('.calc-side-carat').toggle(sideYes);

        var tcw = totalCarat();
        $('#total-carat-display').val(tcw.toFixed(2));
        $('#calc-total-carat').val(tcw.toFixed(2));
        if (!sideYes) $('#side-carat').val(0);
    }

    function calculate() {
        syncUi();
        $('#calc-error').hide().text('');
        $.ajax({
            url: $form.data('url'),
            method: 'POST',
            data: $form.serialize(),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).done(function (response) {
            if (!response || !response.success) {
                $('#calc-error').text((response && response.message) || 'Calculation failed').show();
                return;
            }
            var data = response.data || {};
            $('[data-calc]').each(function () {
                $(this).text(money(data[$(this).data('calc')]));
            });
            $('#display-price').text(Number(data.customerPrice).toFixed(2));
            $('#display-commission').text(Number(data.commission).toFixed(2));
            if (Number(data.goldWeight) > 0) {
                $('#calc-gold-weight').text('Gold weight: ' + Number(data.goldWeight).toFixed(2) + 'g').show();
            } else {
                $('#calc-gold-weight').hide();
            }
        }).fail(function (xhr) {
            var message = 'Calculation failed';
            if (xhr.responseJSON && xhr.responseJSON.message) message = xhr.responseJSON.message;
            else if (xhr.responseJSON && xhr.responseJSON.errors) {
                var errors = xhr.responseJSON.errors;
                message = Object.keys(errors).map(function (key) { return errors[key].join(' '); }).join(' ');
            }
            $('#calc-error').text(message).show();
        });
    }

    function scheduleCalc() {
        clearTimeout(timer);
        timer = setTimeout(calculate, 250);
    }

    $form.on('change input', 'select, input', scheduleCalc);
    syncUi();
    calculate();
})(jQuery);
</script>
@endsection
