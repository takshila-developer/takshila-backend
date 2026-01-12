@extends('layouts.app')

    <title> My Activity – Your Designs, Orders & Earnings | Takshila </title>
     <meta name="description" content="Track your designs (rings, pendants, necklaces, and more), orders, and earnings on your Takshila dashboard – view saved pieces, monitor orders, and manage your jewelry brand all in one place.">
     <meta name="keywords" content="Takshila dashboard, my jewelry designs, order tracking, commission earnings, jewelry design portfolio, account management">

@section('content')
    <style>
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background-color: #92918ed9;
            padding: 20px;
            border-radius: 29px;
            text-align: center;
            width: 100%;
            color: #fff;
            backdrop-filter: blur(6px);
            box-shadow: -1px 1px 1px 4px #585653;
        }

        .my-btn {
            background-color: #252525;
            padding: 15px;
            font-weight: 600;
            font-size: 19px;
            color: #fff;
        }

        /* Set the placeholder color for input fields inside the modal */
        .modal-content input::placeholder,
        .modal-content textarea::placeholder {
            color: #bbb;
            /* Choose your desired placeholder color */
            opacity: 1;
            /* Ensure full opacity for the placeholder */
        }

        /* Error styling for input validation */
        .form-control.error {
            border: 2px solid #dc3545 !important;
            box-shadow: 0 0 5px rgba(220, 53, 69, 0.3) !important;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .form-control.error:focus {
            border-color: #dc3545 !important;
            box-shadow: 0 0 8px rgba(220, 53, 69, 0.4) !important;
        }

        /* Tooltip styling */
        [data-bs-toggle="tooltip"] {
            cursor: help;
        }

        /* Loader container */
        .loader-container {
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: visible;
        }
    </style>

    <section class="pt-5 pb-5">
        <div class="container">
            <div class="row">


                <div class="col-sm-12 d-flex flex-wrap">
                    @if (count($data) > 0)
                        @foreach ($data as $item)
                            <div class="col-sm-3 px-2 width-box">
                                <div class="gallery-box-wp">
                                    <div class="w-100" style="height: 347px overflow: hidden;">
                                        <a href="#" data-bs-toggle="modal" data-bs-target="#productDetailsModal"
                                            data-id="{{ $item['id'] }}">
                                            <img src="{{ $item['image'] ?? 'default.jpg' }}" class="img-fluid"
                                                style="width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <!-- Pagination -->
                        @if ($generatedImages->hasPages())
                            <div class="mt-4 text-center pagination-box mx-auto">
                                {{ $generatedImages->onEachSide(1)->links('vendor.pagination.bootstrap-5') }}
                            </div>
                        @endif
                    @else
                        <div class="col-12 text-center">
                            <div class="empty-state">
                                <i class="fa fa-image" style="font-size: 4rem; color: #ccc; margin-bottom: 1rem;"></i>
                                <h3 class="text-muted">No Activity Yet</h3>
                                <p class="text-muted">You haven't created any designs yet. Start creating your first jewelry
                                    design!</p>
                                <a href="{{ route('home') }}" class="btn btn-primary">Create Your First Design</a>
                            </div>
                        </div>
                    @endif

                </div>


                {{-- <div class="col-sm-5 d-none">
                    <div class="w-100 d-flex flex-wrap form-generate">
                        <div class="col-sm-5">
                            <img src="{{env('ASSET_URL')}}/storage/generated_images/generated_679fb8c86c759.png"
                                class="img-fluid img-generate">
                            <h6 class="text-dark mt-2 order-view">No. Of Order: <strong> 30</strong> Like: <strong> 147
                                </strong> </h6>
                            <ul class="review-list">
                                <li>
                                    <i class="fa fa-star"></i> <i class="fa fa-star"></i>
                                    <i class="fa fa-star"></i> <i class="fa fa-star"></i> <i class="fa fa-star"></i>
                                    <span> Lorem ipsum dolor sit amet, consectetur adipiscing elit. Duis eu velit rutrum,
                                        blandit mi vel, vestibulum nisi. </span>
                                </li>
                                <li>
                                    <i class="fa fa-star"></i> <i class="fa fa-star"></i>
                                    <i class="fa fa-star"></i> <i class="fa fa-star"></i> <i class="fa fa-star"></i>
                                    <span> Lorem ipsum dolor sit amet, consectetur adipiscing elit. Duis eu velit rutrum,
                                        blandit mi vel, vestibulum nisi. </span>
                                </li>
                                <li>
                                    <i class="fa fa-star"></i> <i class="fa fa-star"></i>
                                    <i class="fa fa-star"></i> <i class="fa fa-star"></i> <i class="fa fa-star"></i>
                                    <span> Lorem ipsum dolor sit amet, consectetur adipiscing elit. Duis eu velit rutrum,
                                        blandit mi vel, vestibulum nisi. </span>
                                </li>
                            </ul>
                        </div>

                        <div class="col-sm-7 details-generate ps-3 pt-3">
                            <h3> Rings Jewellry Silver </h3>
                            <h5><i class="fa fa-user-o me-2"></i><strong> Shariq Johns </strong></h5>
                            <p> Lorem ipsum dolor sit amet, consectetur adipiscing elit. Aenean elementum diam quam, in
                                dictum ex fermentum quis. Morbi facilisis consequat tortor,
                                et maximus diam ultricies id. Pellentesque dolor eros, bibendum luctus felis nec, finibus
                                viverra ante. Vivamus sodales suscipit dictum. </p>
                            <p><i class="fa fa-file-o me-2"></i> <span> Gold Type, Diamond </span></p>
                            <div class="d-flex flex-wrap">
                                <h6 class="mt-auto mb-auto"> Price: <span class="d-block fw-bold"> $40.00</span></h6>
                                <button class="btn buy-btn ms-auto"> Buy Now</button>
                            </div>
                        </div>
                    </div>
                </div> --}}

            </div>
        </div>
    </section>







    <!-- Include Product Detail Modal -->
    @include('components.product-detail-modal')



    <!--gallery-->
@endsection

@section('script')
    <script src="{{ env('ASSET_URL') }}/assets/js/alert.js"></script>

    <script>
        $(document).ready(function() {
            $("#productDetailsModal").on("shown.bs.modal", function(event) {

                var triggerElement = $(event.relatedTarget);
                var productId = triggerElement.data("id");

                $("#modalProductId").val(productId);

                // Reset name input to non-editable state
                $('#jewelryNameInput').removeClass('editable').prop('readonly', true);
                $('#editNameBtn').removeClass('active');

                // Reset details textarea to non-editable state
                $('#jewelryDetailsInput').removeClass('editable').prop('readonly', true);
                $('#editDetailsBtn').removeClass('active');

                // Disable Update button initially
                $('#saveJewelryInfoBtn').prop('disabled', true);

                // Store original name value for comparison
                window.originalNameValue = '';

                // Reset Buy Now button state
                const $buyNowBtn = $('#homePageBuyNowBtn');
                $buyNowBtn.html(
                        '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-cart me-1" viewBox="0 0 16 16"><path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l1.313 7h8.17l1.313-7zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2" /></svg><span class="align-middle"> Buy Now </span>'
                    )
                    .prop('disabled', false);

                $.ajax({
                    url: `/my-activity-product/${productId}`,
                    method: "GET",
                    success: function(response) {
                        console.log("=== MY ACTIVITY PAGE PRODUCT DATA ===");
                        console.log("Full response:", response);

                        const product = response.product;

                        // Populate product details
                        $("#modalImage").attr("src", product.image);
                        $("#modalImage").parent("a").attr("href", product.image);
                        $("#jewelryNameInput").val(product.name ?? '');
                        $("#modalUserName").text(product.user?.name ?? 'Unknown User');

                        // Populate price and commission display (calculated price from product)
                        console.log("Product price:", product.price);
                        console.log("Product commission:", product.attributes?.commission);

                        $("#modalPriceDisplay").text(`$${product.price}`);
                        if (product.attributes && product.attributes.commission) {
                            $("#modalCommissionDisplay").text(
                                `$${product.attributes.commission}`);
                        } else {
                            $("#modalCommissionDisplay").text("$0.00");
                        }

                        // Populate details field
                        if (product.details && product.details.trim() !== '') {
                            console.log("Details found in product:", product.details);
                            $("#jewelryDetailsInput").val(product.details);
                            $("#jewelryDetailsInput").attr('placeholder',
                                'Enter details (optional)');
                        } else {
                            console.log("No details found in product");
                            $("#jewelryDetailsInput").val('');
                            $("#jewelryDetailsInput").attr('placeholder',
                                'Description Not Provided');
                        }

                        let attributesData;

                        try {
                            attributesData = typeof product.attributes == "string" ?
                                JSON.parse(product.attributes) :
                                product.attributes;

                            // Filter out calculated price and other pricing fields from display
                            const fieldsToHide = [
                                // Old pricing fields
                                'calculatedPrice', 'commission', 'qualityCost',
                                'metalCost', 'workingChargesCost', 'diamondSettingCost',
                                'certificationCost', 'shipmentCost', 'total', 'royalties',

                                // New pricing fields (from meta_data)
                                'mainTotalPriceValue', 'mainCommissionValue', 'price',

                                // Internal fields
                                'customPrompt', 'prompt', 'description', 'ringDesign'
                            ];


                            // Generate HTML for attributes table - excluding pricing fields
                            let attributesHtml = "";
                            Object.entries(attributesData).forEach(([key, value]) => {
                                // Skip pricing and internal fields
                                if (!fieldsToHide.includes(key)) {
                                    // Format key to be more readable
                                    let displayKey = key
                                        .replace(/([A-Z])/g, ' $1')
                                        .replace(/^./, str => str.toUpperCase())
                                        .replace(/\b\w/g, l => l.toUpperCase());

                                    attributesHtml +=
                                        `<tr><td><strong>${displayKey}</strong></td><td>${value}</td></tr>`;
                                }
                            });

                            $("#meta_data").html(attributesHtml);

                            // Show appropriate community button based on is_community_uploaded
                            const isCommunityUploaded = product.is_community_uploaded ?? false;
                            if (isCommunityUploaded) {
                                $("#community-button").hide();
                                $("#remove-community-button").show();
                            } else {
                                $("#community-button").show();
                                $("#remove-community-button").hide();
                            }

                        } catch (e) {
                            console.error("Error parsing attributes:", e);
                            $("#meta_data").html(
                                '<tr><td colspan="2">Failed to load attributes</td></tr>');
                        }
                    },

                    error: function() {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Failed to load product data. Please try again.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });

            // My Activity Page Buy Now - Add to cart with product's existing specs (no customization)
            $('#homePageBuyNowBtn').on('click', function() {
                const productId = $("#modalProductId").val();
                const jewelryName = $("#jewelryNameInput").val()?.trim() || '';

                if (!productId) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Product ID is missing.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                // Validate product name
                if (!jewelryName || jewelryName === '' || jewelryName === 'N/A') {
                    Swal.fire({
                        title: 'Validation Error',
                        text: 'Please assign a name to your product before purchasing.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                console.log("=== BUY NOW CLICKED ===");
                console.log("Product ID:", productId);

                // Show loading state
                const $btn = $(this);
                const originalText = $btn.html();
                $btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Adding to cart...')
                    .prop('disabled', true);

                // Add to cart with product's existing specs (no customization needed)
                $.ajax({
                    url: "/cart/add",
                    method: "POST",
                    data: {
                        product_id: productId,
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        console.log("Cart add response:", response);
                        if (response.success) {
                            // Redirect to checkout
                            console.log("Redirecting to checkout...");
                            window.location.href = "/checkout";
                        } else {
                            $btn.html(originalText).prop('disabled', false);
                            Swal.fire({
                                title: 'Error',
                                text: response.message || 'Failed to add to cart',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    },
                    error: function(xhr) {
                        $btn.html(originalText).prop('disabled', false);
                        const response = xhr.responseJSON || {};
                        console.error("Cart add error:", response);
                        Swal.fire({
                            title: 'Error',
                            text: response.message ||
                                'Failed to add to cart. Please try again.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });

            // Edit name button handler
            $('#editNameBtn').on('click', function(e) {
                e.preventDefault();
                const $input = $('#jewelryNameInput');
                const $btn = $(this);

                // Toggle editable state
                if ($input.hasClass('editable')) {
                    $input.removeClass('editable').prop('readonly', true);
                    $btn.removeClass('active');
                } else {
                    $input.addClass('editable').prop('readonly', false).focus();
                    $btn.addClass('active');
                    // Select all text for easy editing
                    $input.select();
                }
            });

            // Check if name is modified and has content to enable/disable Update button
            function checkNameForUpdate() {
                const currentName = $('#jewelryNameInput').val().trim();
                const originalName = window.originalNameValue || '';
                const $updateBtn = $('#saveJewelryInfoBtn');

                // Enable button if:
                // 1. Name is modified (different from original) AND has content
                // 2. Or if original was empty and now has content
                if ((currentName !== originalName && currentName !== '') ||
                    (originalName === '' && currentName !== '')) {
                    $updateBtn.prop('disabled', false);
                } else {
                    $updateBtn.prop('disabled', true);
                }
            }

            // Listen for changes in name input
            $(document).on('input', '#jewelryNameInput', function() {
                checkNameForUpdate();
            });

            // Edit details button handler
            $('#editDetailsBtn').on('click', function(e) {
                e.preventDefault();
                const $textarea = $('#jewelryDetailsInput');
                const $btn = $(this);

                // Toggle editable state
                if ($textarea.hasClass('editable')) {
                    $textarea.removeClass('editable').prop('readonly', true);
                    $btn.removeClass('active');
                } else {
                    $textarea.addClass('editable').prop('readonly', false).focus();
                    $btn.addClass('active');
                }
            });
        });
    </script>

    <script>
        $(document).ready(function() {
            //upload to community
            document
                .getElementById("community-button")
                .addEventListener("click", function() {

                    var itemId = document.getElementById("modalProductId")?.value?.trim() || null;
                    var jewelryName = document.getElementById("jewelryNameInput")?.value?.trim() || null;
                    console.log(itemId)
                    console.log(jewelryName)

                    if (!itemId || !jewelryName || jewelryName === 'N/A') {
                        $("#productDetailsModal").modal("hide"); // Hide modal

                        let message = !itemId ? "Item ID not found!" :
                            (jewelryName === 'N/A' ?
                                "Please assign a name to your product (not 'N/A') before posting to community." :
                                "Name field is required!");
                        Swal.fire({
                            title: 'Validation Error',
                            text: message,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });

                        return;
                    }


                    $("#productDetailsModal").modal("hide");

                    Swal.fire({
                        title: 'Confirm Upload',
                        text: 'Are you sure you want to upload this to the community?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, upload it!',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch("/upload-to-community", {
                                    method: "POST",
                                    headers: {
                                        "Content-Type": "application/json",
                                        "X-CSRF-TOKEN": document.querySelector(
                                            'meta[name="csrf-token"]'
                                        ).content,
                                    },
                                    body: JSON.stringify({
                                        item_id: itemId,
                                        jewelry_name: jewelryName,
                                    }),
                                })
                                .then((response) => response.json())
                                .then((data) => {
                                    if (data.success) {
                                        console.log("hide");
                                        Swal.fire({
                                            title: 'Success!',
                                            text: data.message,
                                            icon: 'success',
                                            confirmButtonText: 'OK'
                                        });
                                    } else {
                                        $("#productDetailsModal").modal("hide");
                                        console.log("hide");

                                        Swal.fire({
                                            title: 'Error!',
                                            text: data.message,
                                            icon: 'error',
                                            confirmButtonText: 'OK'
                                        });
                                    }
                                })
                                .catch((error) =>
                                    Swal.fire({
                                        title: 'Error!',
                                        text: 'An error occurred. Please try again.',
                                        icon: 'error',
                                        confirmButtonText: 'OK'
                                    })
                                );
                        }
                    });
                });
        });

        // Remove from community functionality
        document.getElementById("remove-community-button").addEventListener("click", function() {
            var itemId = document.getElementById("modalProductId")?.value?.trim() || null;

            if (!itemId) {
                Swal.fire({
                    title: 'Validation Error',
                    text: 'Item ID not found!',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            $("#productDetailsModal").modal("hide");

            Swal.fire({
                title: 'Confirm Removal',
                text: 'Are you sure you want to remove this design from the community?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, remove it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch("/remove-from-community", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                                    .content,
                            },
                            body: JSON.stringify({
                                item_id: itemId,
                            }),
                        })
                        .then((response) => response.json())
                        .then((data) => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Success!',
                                    text: data.message,
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: data.message,
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch((error) =>
                            Swal.fire({
                                title: 'Error!',
                                text: 'An error occurred. Please try again.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            })
                        );
                }
            });
        });
    </script>

    <script>
        $('#saveJewelryInfoBtn').on('click', function() {
            var name = $('#jewelryNameInput').val().trim();
            var details = $('#jewelryDetailsInput').val().trim();
            var productId = document.getElementById("modalProductId")?.value?.trim() || null;

            // Client-side validation
            if (!productId) {
                Swal.fire({
                    title: 'Error',
                    text: 'Product ID is missing.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            if (!name) {
                Swal.fire({
                    title: 'Error',
                    text: 'Please enter a design name.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            if (name.length > 255) {
                Swal.fire({
                    title: 'Error',
                    text: 'Name cannot exceed 255 characters.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            if (details.length > 1000) {
                Swal.fire({
                    title: 'Error',
                    text: 'Details cannot exceed 1000 characters.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            // Save name
            $.ajax({
                url: "{{ route('product.update.name') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: productId,
                    name: name
                },
                success: function(response) {
                    // Name saved successfully
                },
                error: function(xhr) {
                    console.log("Name save error:", xhr);
                }
            });

            // Save details
            $.ajax({
                url: "{{ route('product.update.details') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: productId,
                    details: details
                },
                success: function(response) {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Jewelry information updated successfully!',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Failed to update details.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        });
    </script>

    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    </script>
@endsection
