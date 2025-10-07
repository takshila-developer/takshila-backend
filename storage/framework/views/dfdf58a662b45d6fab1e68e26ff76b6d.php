    <!-- The Modal -->
    <div class="modal fade" id="productDetailsModal">
        <input type="hidden" id="modalProductId">

        <div class="modal-dialog modal-xl modal-dialog-centered show-modal-ai">
            <div class="modal-content">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-2" data-bs-dismiss="modal"
                    style="color: #fff; z-index:1;"></button>

                <div class="modal-body d-flex flex-wrap p-2 text-center details-generate">
                   

                    <div class="col-sm-7 px-3 d-flex flex-wrap border-right">
                        <!--price box-->
                            <div class="row align-items-center mb-4">
                                <div class="col-sm-6 mb-auto">
                                    <!--<label for="jewelryNameInput" class="form-label text-white mb-0">Name Your-->
                                    <!--    Jewelry</label>-->
                                      <input type="text" class="form-control pro-title" id="jewelryNameInput"
                                        placeholder="Enter name" />
                                </div>
                                
                                <div class="col-sm-6">
                                        <div class="mb-1 text-brown text-end">
                                            <img src="https://ai.takshila.co/public/assets/images/price-icon.png" width="38">
                                            <i class="fa fa-dollar-sign me-0"></i>
                                            <span id="modaPriceDisplay" class="fs19px">$4920.00</span>
                                            <a class="text-white rounded-circle ques-icon" data-bs-toggle="tooltip" aria-label="Final Price of your Design, calculated based the on materials and weights you selected." data-bs-original-title="Final Price of your Design, calculated based the on materials and weights you selected."><i class="fa fa-question"></i></a>
                                        </div>
                                        <hr class="text-white my-0 ms-auto" style="opacity: 0.8; height:2px; width:140px;">
                                        <div class="text-brown text-end">
                                            <img src="https://ai.takshila.co/public/assets/images/discount-icon.png" width="38">
                                            <i class="fa fa-percentage me-0"></i>
                                            <span  id="modalCommissionDisplay" class="fs17px">$00.00 </span>
                                             <a class="text-white rounded-circle ques-icon" data-bs-toggle="tooltip" aria-label="The Payout you’ll earn if someone buys your design, to start earning simple Post your Design on Community." data-bs-original-title="The Payout you’ll earn if someone buys your design, to start earning simple Post your Design on Community."><i class="fa fa-question"></i></a>
                                        </div>

                                </div>
                            </div>
                             <!--price box-->
                             
                        <div class="col-sm-6 ">
                            <table class="table table-dark mt-2">
                            <tbody id="meta_data"></tbody>
                        </table>
                        </div>
                        
                        <div class="col-sm-6 ps-3">
                              <!-- Full Image -->
                             <img src="" class="img-fluid rounded-3" id="modalImage" width="100%" style="max-width: 100%; height: auto;">
                        </div>
                        
                    </div>
                    <!-- Attributes Section -->
                    <div class="col-sm-5 ps-sm-5 ps-3">
                        <h4 class="text-white"><strong>Attributes </strong></h4>
                        
                         <div class="mb-2 mt-5">
                            <div class="w-100 text-start">
                                    <label for="jewelryDetailsInput" class="form-label text-lightgreen fw-bold mb-0 text-left">Details </label>
                                    <textarea class="form-control textarea-home px-0" id="jewelryDetailsInput" rows="3" placeholder="Enter details (optional)"
                                        style="resize: vertical;"></textarea>
                                </div>
                        </div>

                    </div>
                    <!--<div class="col-sm-5">-->
                    <!--</div>-->

                </div>

                <!-- Modal Footer -->
                <div class="modal-footer btn-sec-foo d-flex justify-content-center w-100 gap-1 border-0">
                     <div class="" style="margin-top: -1px;">
                            <button type="button" class="btn btn-primary bg-lightgreen text-green px-5" id="saveJewelryInfoBtn">Update</button>
                        </div>
                    <a href="#" id="checkoutLink" class="btn btn-primary w-auto"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-cart me-1" viewBox="0 0 16 16">
                                        <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2"></path>
                                    </svg> Buy Now</a>
                    <button class="btn btn-secondary w-auto px-4 bg-lightgreen text-green" id="community-button" item-id=""
                        style="display: none;">
                        Post on Community
                    </button>
                    <button class="btn btn-secondary w-auto px-4 bg-lightgreen text-green" id="remove-community-button" item-id=""
                        style="display: none;">
                        Remove from Community
                    </button>

                </div>
            </div>
        </div>
    </div>
<?php /**PATH C:\Users\Hasnat Khan\Desktop\companies\KB-Solution\takshila\live2\resources\views/components/product-detail-modal.blade.php ENDPATH**/ ?>