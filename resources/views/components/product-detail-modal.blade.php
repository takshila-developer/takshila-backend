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
                        <div class="mb-2 text-start w-100">
                            <h5 class="text-lightgreen fw-bold w-100"> Details: </h5>
                            <textarea class="text-lightgreen bg-transparent w-100 outline-none review-textarea" id="jewelryDetailsInput"
                                rows="3" placeholder="Enter details (optional)" style="resize: vertical;"></textarea>
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="modal-footer d-flex justify-content-center w-100 gap-2">
                    <button type="button" class="btn btn-primary bg-lightgreen text-green"
                        id="saveJewelryInfoBtn">Update</button>
                    <button type="button" id="homePageBuyNowBtn" class="btn btn-primary w-auto px-5">Buy Now</button>
                    <button class="btn btn-secondary w-auto px-4 bg-lightgreen text-green" id="community-button"
                        item-id="" style="display: none;">
                        Post on Community
                    </button>
                    <button class="btn btn-secondary w-auto bg-lightgreen text-green px-4" id="remove-community-button"
                        item-id="" style="display: none;">
                        Remove from Community
                    </button>

                </div>
            </div>
        </div>
    </div>
