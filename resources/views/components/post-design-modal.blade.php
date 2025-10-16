<style>
    button.btn-close {
    right: 10px !important;
    top: 8px !important;
    }
    .form-control {
    border-radius: 4px !important;
    border-color: #f5e6d7 !important;
    color: #f5e6d7;
}
    .form-control::-webkit-input-placeholder{  color: #f5e6d7 !important; }
</style>

<!-- Post Design Modal -->
<div class="modal fade" id="postDesignModal" tabindex="-1" aria-labelledby="postDesignLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered post-modal jewelry-modal">
        <div class="modal-content">
            <div class="px-0 pb-2">
                <h5 class="modal-title text-white pro-title border-0 fw-bold text-start" id="postDesignLabel">Post Your Design</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <form id="ringForm2" action="{{ url('store-custom-design') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    <!-- Your other form inputs -->

                    <input type="hidden" name="action_type" id="action_type" value="post">
                    <div class="row">
                        <div class="col-6 pe-sm-4">
                            <!-- Gold Options -->
                            <div class="form-section mt-2">
                                <h2 class="fw-bold text-white h5 mb-2 text-start">Gold Options</h2>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="mb-2 field-design text-start">
                                            <label for="goldType" class="form-label text-start text-white d-block">Type</label>
                                            <label class="radio-container">Rose
                                                <input type="radio" name="goldType" value="rose" checked>
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">Yellow
                                                <input type="radio" name="goldType" value="yellow">
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">White
                                                <input type="radio" name="goldType" value="white">
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 text-start">
                                        <div class="mb-2 field-design text-start">
                                            <label for="goldKarat" class="form-label text-start text-white d-block">Karat</label>

                                            <label class="radio-container">10K
                                                <input type="radio" name="goldKarat" value="10K" checked>
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">14K
                                                <input type="radio" name="goldKarat" value="14K">
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">18K
                                                <input type="radio" name="goldKarat" value="18K">
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-sm-12">
                                        <div class="mb-2">
                                            <label for="ringSize" class="form-label text-white text-start">Ring Size
                                                (US)</label>
                                            <select id="ringSize" name="ringSize" class="form-select">
                                                   <script>
                                                    for (let i = 3; i <= 13.5; i += 0.5) {
                                                        let decimalValue = i.toFixed(1);
                                                        document.write(`<option value="${decimalValue}">${decimalValue}</option>`);
                                                    }
                                                </script>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Diamond Options -->
                            <div class="form-section mt-2">
                                <h2 class="fw-bold text-white text-start h5 mb-2">Diamond Options</h2>
                                <div class="row">
                                    <div class="col-sm-12 pe-2">
                                        <div class="mb-2 mt-2">
                                            <label for="diamondShapeModal" class="form-label text-white text-start">Shape</label>
                                            <select class="form-select" id="diamondShapeModal" name="diamondShape">
                                                <option value="Round"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/round1.png">Round
                                                </option>
                                                <option value="Princess"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/princess1.png">
                                                    Princess
                                                </option>
                                                <option value="Emerald"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/emerald1.png">
                                                    Emerald
                                                </option>
                                                <option value="Oval"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/oval1.png">Oval
                                                </option>
                                                <option value="Marquise"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/marquise1.png">
                                                    Marquise
                                                </option>
                                                <option value="Cushion"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/cushion1.png">
                                                    Cushion
                                                </option>
                                                <option value="Radiant"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/radiant1.png">
                                                    Radiant
                                                </option>
                                                <option value="Pear"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/pear1.png">Pear
                                                </option>
                                                <option value="Asscher"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/asscher1.png">
                                                    Asscher
                                                </option>
                                                <option value="Heart"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/heart1.png">Heart
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-12 mt-2">
                                        <div class="mb-2 field-design">
                                            <label for="qualityRangeModal" class="form-label text-white d-block">
                                                Quality
                                            </label>
                                            <div class="rangeWrap">
                                                <input type="range" list="qualityTicksModal" id="qualityRangeModal"
                                                    min="0" max="2" step="1" />
                                            </div>

                                            <!-- Slider labels (will be updated with price dynamically) -->
                                            <ul id="qualityLabelsModal"
                                                class="cut-range col-3 d-flex list-unstyled mt-2 pt-2 w-100 justify-content-between">
                                                <li>Good</li>
                                                <li>Premium</li>
                                                <li>Excellent</li>
                                            </ul>

                                            <!-- Hidden input so the form submits the actual quality (good/premium/excellent) -->
                                            <input type="hidden" id="qualityValueModal" name="quality"
                                                value="good" />
                                        </div>
                                    </div>

                                    <div class="col-sm-6 col-xs-12 pe-2">
                                        <div class="mb-2 text-start">
                                            <label for="centerStoneCaratModal" class="form-label text-start text-white">Center
                                                Stone Carat</label>
                                            <input type="number" id="centerStoneCaratModal" name="centerStoneCarat"
                                                value="1" step="0.01" placeholder="e.g., 1.50"
                                                class="form-control number-field" />
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-xs-12 ps-2">
                                        <div class="mb-2">
                                            <label for="totalCaratWeightModal"
                                                class="form-label text-white d-flex align-items-center">
                                                Total Carat Weight
                                                <i class="fa fa-info-circle ms-2" id="totalCaratWeightInfoModal"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Total carat weight includes the center stone plus any additional stones. It cannot be smaller than the center stone weight."
                                                    style="cursor: help; font-size: 14px; color: #537d7f;"></i>
                                            </label>
                                            <input type="number" id="totalCaratWeightModal" name="totalCaratWeight"
                                                value="1" step="0.01" placeholder="e.g., 2.00"
                                                class="form-control number-field" />
                                            <div id="totalCaratWeightErrorModal" class="text-danger mt-1"
                                                style="display: none;">
                                                Total carat weight can't be smaller than the Center stone weight,
                                                because it already counts the Center stone.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 ps-sm-3">
                            <div class="row">
                            <!-- Name Field -->
                            <div class="mb-3 col-sm-6 col-xs-12">
                                <!--<label for="designName" class="form-label text-white">Design Name</label>-->
                                <input type="text" class="form-control" id="designName" name="name"
                                    placeholder="Design Name" required>
                            </div>
                        
                            <!-- Price -->
                            <div class="mb-3 col-sm-6 col-xs-12">
                                <!--<label for="designPrice" class="form-label text-white">Price ($)</label>-->
                                <input type="number" class="form-control" id="designPrice" placeholder="Royalties"
                                    name="price" required>
                            </div>

                                <!-- Multiple Image Upload -->
                            <div class="mb-3 text-start">
                                <label class="form-label">Upload Images</label>
                                <input type="file" class="form-control" id="designImages" name="images[]"
                                    multiple accept="image/*" required>
                            </div>


                             <!-- Description (Stored in meta_data) -->
                            <div class="mb-3">
                                <!--<label for="designDescription" class="form-label text-white">Description</label>-->
                                <textarea class="form-control review-textarea" id="designDescription" name="description" rows="3" placeholder="Description"
                                    required></textarea>
                            </div>
                        </div>

                        
                            <div class="w-100">
                                <button type="submit" class="btn btn-primary me-2"
                                    onclick="document.getElementById('action_type').value='buy_now'">
                                    Buy Now</button>
                                <button type="submit" class="btn btn-primary bg-lightgreen text-green ml-3"
                                    onclick="document.getElementById('action_type').value='post'">Post On
                                    Community</button>
                            </div>

                            <!-- Attributes Display -->
                            <div class="table-wrapper mt-4 details-generate">
                                <h4 class="text-white text-start"><strong>Design Attributes:</strong></h4>
                                <table class="table table-dark mt-2">
                                    <tbody id="modalAttributes">
                                        <tr>
                                            <td><strong>Gold Type</strong></td>
                                            <td><span id="attrGoldType">Rose</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Gold Karat</strong></td>
                                            <td><span id="attrGoldKarat">10K</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Ring Size</strong></td>
                                            <td><span id="attrRingSize">-</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Diamond Shape</strong></td>
                                            <td><span id="attrDiamondShape">Round</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Quality</strong></td>
                                            <td><span id="attrQuality">Good</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Center Stone Carat</strong></td>
                                            <td><span id="attrCenterStoneCarat">-</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Total Carat Weight</strong></td>
                                            <td><span id="attrTotalCaratWeight">-</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Price</strong></td>
                                            <td><span class="mainTotalPriceValue">$0.00</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Commission</strong></td>
                                            <td><span class="mainCommissionValue">$0.00</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
