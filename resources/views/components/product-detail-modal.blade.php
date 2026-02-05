    <!-- The Modal -->
    <style>
        /* Style for jewelry name input */
        #jewelryNameInput {
            pointer-events: none;
            transition: all 0.3s ease;
        }

        #jewelryNameInput.editable {
            pointer-events: auto;
            border: 2px solid #537d7f !important;
            background-color: rgba(83, 125, 127, 0.1) !important;
            padding: 8px 12px !important;
            border-radius: 5px;
            outline: none;
        }

        #jewelryNameInput.editable:focus {
            border-color: #6b9fa1 !important;
            background-color: rgba(83, 125, 127, 0.2) !important;
            box-shadow: 0 0 10px rgba(83, 125, 127, 0.3);
        }

        .edit-btn {
            color: #f5e6d7;
            font-size: 18px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .edit-btn:hover {
            color: #f5e6d7;
            transform: scale(1.1);
        }

        .edit-btn.active {
            color: #f5e6d7;
        }

        /* Style for jewelry details textarea */
        #jewelryDetailsInput {
            pointer-events: none;
            transition: all 0.3s ease;
            border: none !important;
            padding: 0 !important;
        }

        #jewelryDetailsInput.editable {
            pointer-events: auto;
            border: 2px solid #537d7f !important;
            background-color: rgba(83, 125, 127, 0.1) !important;
            padding: 8px 12px !important;
            border-radius: 5px;
            outline: none;
        }

        #jewelryDetailsInput.editable:focus {
            border-color: #6b9fa1 !important;
            background-color: rgba(83, 125, 127, 0.2) !important;
            box-shadow: 0 0 10px rgba(83, 125, 127, 0.3);
        }

        /* Product Tags Display Styles */
        .product-tag-badge {
            background-color: rgba(245, 230, 215, 0.2);
            color: #f5e6d7;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            border: 1px solid rgba(245, 230, 215, 0.3);
            display: inline-block;
            margin: 3px;
        }
    </style>

    <div class="modal fade" id="productDetailsModal">
        <input type="hidden" id="modalProductId">

        <div class="modal-dialog modal-xl modal-dialog-centered show-modal-ai">
            <div class="modal-content">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-2" data-bs-dismiss="modal"
                    style="color: #fff; z-index:1;"></button>

                <div class="modal-body d-flex flex-wrap px-sm-4 px-2 text-center">
                    <div class="col-sm-7 col-xs-12 border-right pe-sm-3 pe-0">
                        <div class="row mb-3">
                            <div class="col-6 col-6 position-relative text-start">
                                <a href="#" class="edit-btn" id="editNameBtn"
                                    style="position: absolute; top: -5px; right: 0; z-index: 10;"><i
                                        class="fa fa-edit"></i></a>
                                <input type="text"
                                    class="pro-title border-0 fw-bold bg-transparent p-0 outline-none w-100"
                                    id="jewelryNameInput" placeholder="Name Your Design"
                                    style="font-size: 31px !important" readonly />
                            </div>
                            <div class="col-sm-6 col-6">
                                <div class="mb-3">
                                    <div class="mb-1 text-brown text-end">
                                        <img src="{{ env('ASSET_URL') }}/assets/images/price-icon.png" width="38">
                                        <i class="fa fa-dollar-sign me-0"></i>
                                        <span id="modalPriceDisplay" class="fs19px">$13212.80</span>
                                        <a class="text-white rounded-circle ques-icon" data-bs-toggle="tooltip"
                                            aria-label="Final Price of your Design, calculated based the on materials and weights you selected."
                                            data-bs-original-title="Final Price of your Design, calculated based the on materials and weights you selected."><i
                                                class="fa fa-question"></i></a>
                                    </div>
                                    <hr class="text-white my-0 ms-auto" style="opacity: 0.8; height:2px; width:140px;">
                                    <div class="text-brown text-end">
                                        <img src="{{ env('ASSET_URL') }}/assets/images/discount-icon.png"
                                            width="38">
                                        <i class="fa fa-percentage me-0"></i>
                                        <span id="modalCommissionDisplay" class="fs17px">$462.45</span>
                                        <a class="text-white rounded-circle ques-icon" data-bs-toggle="tooltip"
                                            aria-label="The Payout you’ll earn if someone buys your design, to start earning simple Post your Design on Community."
                                            data-bs-original-title="The Payout you’ll earn if someone buys your design, to start earning simple Post your Design on Community."><i
                                                class="fa fa-question"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <div class="row">
                            <!-- Attributes Section -->
                            <div class="col-sm-6 col-12 details-generate">
                                <table class="table table-dark">
                                    <tbody id="meta_data"></tbody>
                                </table>
                            </div>
                            <div class="col-sm-6 col-12 px-3">
                                <!-- Full Image -->
                                <a href="" data-fancybox="gallery" data-caption=""><img src=""
                                        class="img-fluid img-generate" id="modalImage" width="100%"
                                        style="max-width: 100%; height: auto;"></a>
                                
                                <!-- Tags Section -->
                                <div id="productTagsDisplay" class="mt-3 mb-3">
                                    <!-- Tags will be displayed here -->
                                </div>
                                
                                <!-- Disclaimer -->
                                <p class="text-white mt-3 mb-0"
                                    style="font-size: 14px; line-height: 1.5; font-style: italic;">
                                    Wanna fine-tune your design? Checkout and Edit with our CAD team, see it in 3D, and
                                    approve every detail before we start casting.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-5 col-12 details-generate ps-sm-5 ps-4 pt-3">
                        <h2 class="text-white"><strong>Attributes </strong></h2>
                        <div class="mb-2 text-start w-100 position-relative">
                            <a href="#" class="edit-btn" id="editDetailsBtn"
                                style="position: absolute; top: -5px; right: 0; z-index: 10;"><i
                                    class="fa fa-edit"></i></a>
                            <textarea class="text-lightgreen bg-transparent w-100 outline-none review-textarea border-0 p-0"
                                id="jewelryDetailsInput" rows="3" placeholder="Description Not Provided"
                                style="resize: vertical; border: none !important;" readonly></textarea>
                        </div>

                        <!-- Selection Panel -->
                        <div class="mt-4">
                            <!-- Metal Options -->
                            <div class="form-section mt-2">
                                <h2 class="fw-bold text-white h5 mb-2 text-start">Metal Options</h2>
                                <div class="row">
                                    <div class="col-sm-12">
                                        <div class="mb-2 field-design text-start">
                                            <label for="homePageMetalType"
                                                class="form-label text-start text-white d-block">Metal Type</label>
                                            <label class="radio-container">Gold
                                                <input type="radio" name="homePageMetalType" id="homePageMetalTypeGold"
                                                    value="gold" checked>
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">Silver
                                                <input type="radio" name="homePageMetalType"
                                                    id="homePageMetalTypeSilver" value="silver">
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </div>
                                    <div id="homePageGoldOptionsSection" class="col-sm-12">
                                        <div class="row">
                                            <div class="col-sm-6">
                                                <div class="mb-2 field-design text-start">
                                                    <label for="homePageGoldType"
                                                        class="form-label text-start text-white d-block">Type</label>
                                                    <label class="radio-container">Rose
                                                        <input type="radio" name="homePageGoldType" id="homePageGoldTypeRose"
                                                            value="rose" checked>
                                                        <span class="checkmark"></span>
                                                    </label>
                                                    <label class="radio-container">Yellow
                                                        <input type="radio" name="homePageGoldType"
                                                            id="homePageGoldTypeYellow" value="yellow">
                                                        <span class="checkmark"></span>
                                                    </label>
                                                    <label class="radio-container">White
                                                        <input type="radio" name="homePageGoldType"
                                                            id="homePageGoldTypeWhite" value="white">
                                                        <span class="checkmark"></span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 text-start">
                                                <div class="mb-2 field-design text-start">
                                                    <label for="homePageGoldKarat"
                                                        class="form-label text-start text-white d-block">Karat</label>
                                                    <label class="radio-container">10K
                                                        <input type="radio" name="homePageGoldKarat"
                                                            id="homePageGoldKarat10K" value="10K" checked>
                                                        <span class="checkmark"></span>
                                                    </label>
                                                    <label class="radio-container">14K
                                                        <input type="radio" name="homePageGoldKarat"
                                                            id="homePageGoldKarat14K" value="14K">
                                                        <span class="checkmark"></span>
                                                    </label>
                                                    <label class="radio-container">18K
                                                        <input type="radio" name="homePageGoldKarat"
                                                            id="homePageGoldKarat18K" value="18K">
                                                        <span class="checkmark"></span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-12">
                                        <div class="mb-2">
                                            <label for="homePageRingSize"
                                                class="form-label text-white text-start">Ring Size (US)</label>
                                            <select id="homePageRingSize" name="homePageRingSize"
                                                class="form-select">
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

                            <!-- Stone Options -->
                            <div class="form-section mt-2">
                                <h2 class="fw-bold text-white text-start h5 mb-2">Stone Options</h2>
                                <div class="row">
                                    <div class="col-sm-12">
                                        <div class="mb-2 field-design text-start">
                                            <label for="homePageStoneType"
                                                class="form-label text-start text-white d-block">Stone Type</label>
                                            <label class="radio-container">Diamond
                                                <input type="radio" name="homePageStoneType" id="homePageStoneTypeDiamond"
                                                    value="diamond" checked>
                                                <span class="checkmark"></span>
                                            </label>
                                            <label class="radio-container">Moissanite
                                                <input type="radio" name="homePageStoneType"
                                                    id="homePageStoneTypeMoissanite" value="moissanite">
                                                <span class="checkmark"></span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-sm-12 pe-2">
                                        <div class="mb-2 mt-2">
                                            <label for="homePageDiamondShape"
                                                class="form-label text-white text-start">Shape</label>
                                            <select class="form-select" id="homePageDiamondShape"
                                                name="homePageDiamondShape">
                                                <option value="Round"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/round1.png">Round
                                                </option>
                                                <option value="Princess"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/princess1.png">
                                                    Princess</option>
                                                <option value="Emerald"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/emerald1.png">
                                                    Emerald</option>
                                                <option value="Oval"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/oval1.png">Oval
                                                </option>
                                                <option value="Marquise"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/marquise1.png">
                                                    Marquise</option>
                                                <option value="Cushion"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/cushion1.png">
                                                    Cushion</option>
                                                <option value="Radiant"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/radiant1.png">
                                                    Radiant</option>
                                                <option value="Pear"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/pear1.png">Pear
                                                </option>
                                                <option value="Asscher"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/asscher1.png">
                                                    Asscher</option>
                                                <option value="Heart"
                                                    data-src="{{ env('ASSET_URL') }}/assets/images/heart1.png">Heart
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-12 mt-2" id="homePageQualitySection">
                                        <div class="mb-2 field-design">
                                            <label for="homePageQualityRange"
                                                class="form-label text-white d-block">Quality</label>
                                            <div class="rangeWrap">
                                                <input type="range" list="homePageQualityTicks"
                                                    id="homePageQualityRange" min="0" max="2"
                                                    step="1" />
                                            </div>
                                            <!-- Slider labels -->
                                            <ul id="homePageQualityLabels"
                                                class="cut-range col-3 d-flex list-unstyled mt-2 pt-2 w-100 justify-content-between">
                                                <li>Good</li>
                                                <li>Premium</li>
                                                <li>Excellent</li>
                                            </ul>
                                            <!-- Hidden input so the form submits the actual quality (good/premium/excellent) -->
                                            <input type="hidden" id="homePageQualityValue" name="homePageQuality"
                                                value="good" />
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-xs-12 pe-2">
                                        <div class="mb-2 text-start">
                                            <label for="homePageCenterStoneCarat"
                                                class="form-label text-start text-white">Center Stone Carat</label>
                                            <input type="number" id="homePageCenterStoneCarat"
                                                name="homePageCenterStoneCarat" value="1" step="0.01"
                                                placeholder="e.g., 1.50" class="form-control number-field" />
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-xs-12 ps-2">
                                        <div class="mb-2">
                                            <label for="homePageTotalCaratWeight"
                                                class="form-label text-white d-flex align-items-center">
                                                Total Carat Weight
                                                <i class="fa fa-info-circle ms-2" id="homePageTotalCaratWeightInfo"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Total carat weight includes the center stone plus any additional stones. It cannot be smaller than the center stone weight."
                                                    style="cursor: help; font-size: 14px; color: #537d7f;"></i>
                                            </label>
                                            <input type="number" id="homePageTotalCaratWeight"
                                                name="homePageTotalCaratWeight" value="1" step="0.01"
                                                placeholder="e.g., 2.00" class="form-control number-field" />
                                            <div id="homePageTotalCaratWeightError" class="text-danger mt-1"
                                                style="display: none;">
                                                Total carat weight can't be smaller than the Center stone weight,
                                                because it already counts the Center stone.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Dynamic Pricing Details Summary -->
                            <div class="mt-4 pb-4 w-100 text-start" id="homePagePricingDetails"
                                style="display: none;">
                                <h5 class="text-lightgreen fw-bold"> Summary: </h5>

                                <!-- Pricing Breakdown -->
                                <h6 class="text-white mb-3">Pricing Breakdown:</h6>
                                <div class="pricing-breakdown">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white" id="homePageQualityCostLabel">Quality Cost:</span>
                                        <span class="text-lightgreen" id="homePageQualityCost">$0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white">Metal Cost:</span>
                                        <span class="text-lightgreen" id="homePageMetalCost">$0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white">Working Charges:</span>
                                        <span class="text-lightgreen" id="homePageWorkingCharges">$0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white">Setting Cost:</span>
                                        <span class="text-lightgreen" id="homePageSettingCost">$0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white">Certification:</span>
                                        <span class="text-lightgreen" id="homePageCertificationCost">$0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white">Shipping:</span>
                                        <span class="text-lightgreen" id="homePageShippingCost">$0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2" id="homePageRoyaltiesRow"
                                        style="display: none;">
                                        <span class="text-white">Designer Royalties:</span>
                                        <span class="text-lightgreen" id="homePageRoyaltiesCost">$0.00</span>
                                    </div>
                                    <hr class="text-lightgreen">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white fw-bold">Total Price:</span>
                                        <span class="text-lightgreen fw-bold" id="homePageTotalPrice">$0.00</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="modal-footer d-flex justify-content-center w-100 gap-2">
                    <button type="button" class="btn btn-primary bg-lightgreen text-green" id="saveJewelryInfoBtn"
                        disabled>Update</button>
                    <button type="button" id="homePageBuyNowBtn" class="btn btn-primary w-auto px-5">Buy
                        Now</button>
                    <button class="btn btn-secondary w-auto px-4 bg-lightgreen text-green" id="community-button"
                        item-id="" style="display: none;">
                        Post on Community
                    </button>
                    <button class="btn btn-secondary w-auto bg-lightgreen text-green px-4"
                        id="remove-community-button" item-id="" style="display: none;">
                        Remove from Community
                    </button>

                </div>
            </div>
        </div>
    </div>

    <!-- Tag Assignment Modal -->
    <div class="modal fade" id="tagAssignmentModal" tabindex="-1" aria-labelledby="tagAssignmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered jewelry-modal">
            <div class="modal-content">
                <div class="px-0 pb-2">
                    <h5 class="modal-title text-white pro-title border-0 fw-bold text-center" id="tagAssignmentModalLabel">Assign Tags</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <p class="text-white mb-4">Add tags to help others discover your product</p>
                    
                    <div class="position-relative mb-4 mx-auto" style="max-width: 500px;">
                        <input type="text" 
                            class="form-control" 
                            id="tagAssignmentInput" 
                            placeholder="Type to search or add tags..."
                            autocomplete="off"
                            style="text-align: center;">
                        <div id="tagAssignmentAutocomplete" class="position-absolute w-100 rounded mt-1" 
                            style="max-height: 200px; overflow-y: auto; z-index: 1000; display: none; background-color: rgba(146, 145, 142, 0.95); backdrop-filter: blur(6px); border: 1px solid #585653;">
                        </div>
                    </div>
                    
                    <div id="tagAssignmentSelectedContainer" class="d-flex flex-wrap gap-2 justify-content-center mb-3" style="min-height: 40px;">
                        <p class="text-muted small mb-0 w-100">No tags selected</p>
                    </div>
                    
                    <div class="text-muted small mb-3">
                        <i class="fa fa-info-circle"></i> Press Enter to add a tag or click on suggestions
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-center w-100 gap-2 border-0 pt-2 pb-3">
                    <button type="button" class="btn btn-secondary w-auto px-4 bg-lightgreen text-green" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary w-auto px-5 bg-lightgreen text-green" id="confirmTagAssignmentBtn">
                        Continue to Upload
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Tag Assignment Modal Styles */
        #tagAssignmentModal .form-control {
            border-radius: 4px !important;
            border-color: #f5e6d7 !important;
            color: #f5e6d7;
            background-color: transparent;
            text-align: center;
        }

        #tagAssignmentModal .form-control::-webkit-input-placeholder {
            color: #f5e6d7 !important;
            text-align: center;
        }

        #tagAssignmentModal .form-control:focus {
            border-color: #f5e6d7 !important;
            box-shadow: 0 0 5px rgba(245, 230, 215, 0.3);
            background-color: rgba(245, 230, 215, 0.1) !important;
            color: #f5e6d7;
            text-align: center;
        }

        #tagAssignmentAutocomplete {
            box-shadow: -1px 1px 1px 4px #585653;
        }

        .tag-suggestion-item {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(245, 230, 215, 0.2);
            cursor: pointer;
            color: #f5e6d7;
            transition: all 0.2s ease;
        }

        .tag-suggestion-item:last-child {
            border-bottom: none;
        }

        .tag-suggestion-item:hover {
            background-color: rgba(245, 230, 215, 0.2) !important;
            color: #fff !important;
        }

        .tag-badge-assignment {
            background-color: rgba(245, 230, 215, 0.2);
            color: #f5e6d7;
            padding: 8px 15px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            border: 1px solid rgba(245, 230, 215, 0.3);
            margin: 5px;
        }

        .tag-badge-assignment .tag-remove-btn {
            background: rgba(220, 53, 69, 0.8);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            cursor: pointer;
            padding: 0;
            line-height: 1;
            transition: all 0.2s ease;
        }

        .tag-badge-assignment .tag-remove-btn:hover {
            background: rgba(220, 53, 69, 1);
            transform: scale(1.1);
        }
    </style>
