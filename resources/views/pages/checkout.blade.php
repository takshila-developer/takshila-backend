@extends('layouts.app')

@section('content')

    <style>
        .preview-container {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .preview-container img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #ddd;
            padding: 3px;
            background: #fff;
        }

        .file-upload-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .file-upload-wrapper input {
            display: none;
        }

        .custom-file-label {
            background: #204e4a;
            color: white;
            padding: 10px 15px;
            border-radius: 20px;
            cursor: pointer;
            display: inline-block;
        }

        .custom-file-label:hover {
            background: #1b3f3c;
        }

        .custom-checkbox .custom-control-input {
            width: 16px;
            height: 16px;
            vertical-align: middle;
        }

        /* Force state field visibility */
        #shipping_state_dropdown.hidden,
        #billing_state_dropdown.hidden {
            display: none !important;
        }

        #shipping_state_input.hidden,
        #billing_state_input.hidden {
            display: none !important;
        }

        #shipping_state_dropdown.visible,
        #billing_state_dropdown.visible {
            display: block !important;
        }

        #shipping_state_input.visible,
        #billing_state_input.visible {
            display: block !important;
        }
    </style>
    <div class="container pb-4">
        <div class="py-5 text-center">
            <h2 class="text-dark fw-bold">Checkout form</h2>
        </div>

        <!-- Debug info - remove after testing -->
        {{-- <div class="alert alert-warning">
            <strong>Debug Info:</strong><br>
            <strong>Cart Item Details:</strong><br>
            - ID: {{ $cartItem->id ?? 'N/A' }}<br>
            - Product ID: {{ $cartItem->product_id ?? 'N/A' }}<br>
            - Quantity: {{ $cartItem->quantity ?? 'N/A' }}<br>
            - Amount: ${{ $cartItem->amount ?? 'N/A' }}<br>
            - Product Options RAW:
            {{ is_array($cartItem->product_options) ? json_encode($cartItem->product_options) : $cartItem->product_options ?? 'N/A' }}<br><br>

            <strong>Processed Data:</strong><br>
            - Product Meta Data: {{ json_encode($product->meta_data ?? [], JSON_PRETTY_PRINT) }}<br>
            - Product Options: {{ jso   n_encode($productOptions ?? [], JSON_PRETTY_PRINT) }}<br>
            - Product Base Price: ${{ $product->price ?? 'N/A' }}
        </div> --}}

        <form action="{{ route('checkout.stripe') }}" method="POST" enctype="multipart/form-data" id="checkoutForm" novalidate>
            {{-- Hidden cart_id to ensure we use the correct cart item --}}
            <input type="hidden" name="cart_id" value="{{ $cartItem->id }}">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @error('customer.firstName')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('customer.lastName')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('customer.email')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('shipping.address')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('shipping.address2')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('shipping.country')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('shipping.state')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('shipping.zip')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('shipping.city')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('billing.address')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('billing.address2')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @error('billing.city')
                <span class="text-danger small">{{ $message }}</span>
            @enderror
            @csrf
            <div class="row checkout-form-wp">
                <div class="col-md-4 order-md-2 mb-4">
                    <img src="{{ $product->image }}" class="w-100 rounded-4 mb-3">

                    <!-- Designer Information -->
                    @if ($product->user)
                        <h5 class="text-dark mb-3">Designer Information</h5>
                        <ul class="list-group mb-3">
                            <li class="list-group-item d-flex justify-content-between lh-condensed">
                                <div>
                                    <h6 class="my-0">Designer Name</h6>
                                </div>
                                <span class="text-muted">{{ $product->user->name }}</span>
                            </li>
                        </ul>
                    @endif

                    <h4 class="text-dark mb-3">Order Summary</h4>
                    <ul class="list-group mb-3">
                        <li class="list-group-item d-flex justify-content-between lh-condensed">
                            <div>
                                <h6 class="my-0">Product Name</h6>
                            </div>
                            <span
                                class="text-muted">{{ $product->name && $product->name !== 'N/A' && trim($product->name) !== '' ? $product->name : 'Name Your Design' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between lh-condensed">
                            <div>
                                <h6 class="my-0">Price</h6>
                            </div>
                            <span class="text-muted">${{ number_format($cartItem->amount ?? $product->price, 2) }}</span>
                        </li>
                    </ul>

                    @if ($product->meta_data)
                        <h5 class="text-dark mb-3">Product Details</h5>


                        <ul class="list-group mb-3">
                            @if (isset($product->meta_data['goldType']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Gold Type</h6>
                                    </div>
                                    <span class="text-muted">{{ ucfirst($product->meta_data['goldType']) }} Gold</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['goldKarat']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Gold Karat</h6>
                                    </div>
                                    <span class="text-muted">{{ $product->meta_data['goldKarat'] }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['ringSize']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Ring Size</h6>
                                    </div>
                                    <span class="text-muted">{{ $product->meta_data['ringSize'] }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['diamondShape']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Diamond Shape</h6>
                                    </div>
                                    <span class="text-muted">{{ $product->meta_data['diamondShape'] }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['quality']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Quality</h6>
                                    </div>
                                    <span class="text-muted">{{ ucfirst($product->meta_data['quality']) }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['centerStoneCarat']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Center Stone Carat</h6>
                                    </div>
                                    <span class="text-muted">{{ $product->meta_data['centerStoneCarat'] }} carat</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['totalCaratWeight']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Total Carat Weight</h6>
                                    </div>
                                    <span class="text-muted">{{ $product->meta_data['totalCaratWeight'] }} carat</span>
                                </li>
                            @endif
                            @if ($product->details && trim($product->details) !== '')
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Ring Details</h6>
                                        <span class="text-muted">{{ $product->details }}</span>
                                    </div>
                                </li>
                            @elseif (isset($product->meta_data['goldType']) ||
                                    isset($product->meta_data['goldKarat']) ||
                                    isset($product->meta_data['ringSize']) ||
                                    isset($product->meta_data['quality']))
                                <li class="list-group-item">
                                    <div>
                                        <h6 class="my-0 mb-2">Ring Details</h6>
                                        <div class="small text-muted">
                                            @if (isset($product->meta_data['goldType']))
                                                <span class="d-block">Gold Type:
                                                    {{ ucfirst($product->meta_data['goldType']) }}</span>
                                            @endif
                                            @if (isset($product->meta_data['goldKarat']))
                                                <span class="d-block">Gold Karat:
                                                    {{ $product->meta_data['goldKarat'] }}</span>
                                            @endif
                                            @if (isset($product->meta_data['ringSize']))
                                                <span class="d-block">Ring Size: {{ $product->meta_data['ringSize'] }}
                                                    (US)</span>
                                            @endif
                                            @if (isset($product->meta_data['quality']))
                                                <span class="d-block">Quality:
                                                    {{ ucfirst($product->meta_data['quality']) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endif
                        </ul>

                        <!-- Costing -->
                        <h5 class="text-dark mb-3">Costing</h5>
                        <ul class="list-group mb-3">
                            @if (isset($product->meta_data['qualityCost']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Quality Cost</h6>
                                    </div>
                                    <span
                                        class="text-muted">${{ number_format($product->meta_data['qualityCost'], 2) }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['metalCost']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Metal Cost</h6>
                                    </div>
                                    <span
                                        class="text-muted">${{ number_format($product->meta_data['metalCost'], 2) }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['workingChargesCost']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Working Charges</h6>
                                    </div>
                                    <span
                                        class="text-muted">${{ number_format($product->meta_data['workingChargesCost'], 2) }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['diamondSettingCost']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Setting Cost</h6>
                                    </div>
                                    <span
                                        class="text-muted">${{ number_format($product->meta_data['diamondSettingCost'], 2) }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['certificationCost']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Certification Cost</h6>
                                    </div>
                                    <span
                                        class="text-muted">${{ number_format($product->meta_data['certificationCost'], 2) }}</span>
                                </li>
                            @endif
                            @if (isset($product->meta_data['shipmentCost']))
                                <li class="list-group-item d-flex justify-content-between lh-condensed">
                                    <div>
                                        <h6 class="my-0">Shipping Cost</h6>
                                    </div>
                                    <span
                                        class="text-muted">${{ number_format($product->meta_data['shipmentCost'], 2) }}</span>
                                </li>
                            @endif
                        </ul>
                    @else
                        <div class="alert alert-info">
                            <span class="text-dark">No product configuration data available</span>
                        </div>
                    @endif
                </div>

                <div class="col-md-8 order-md-1 billing-box">
                    <h4 class="mb-3 text-dark">Customer Information</h4>
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="cart_id" value="{{ $cartItem->id }}">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="customer_firstName">First name</label>
                            @php
                                $firstName =
                                    $savedCustomerInfo->first_name ?? (explode(' ', $user->name ?? '')[0] ?? '');
                            @endphp
                            <input type="text" class="form-control" id="customer_firstName"
                                name="customer[firstName]" placeholder=""
                                value="{{ old('customer.firstName', $firstName) }}" required>
                            <div class="invalid-feedback">Valid first name is required.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="customer_lastName">Last name</label>
                            @php
                                $lastName =
                                    $savedCustomerInfo->last_name ?? (explode(' ', $user->name ?? '', 2)[1] ?? '');
                            @endphp
                            <input type="text" class="form-control" id="customer_lastName" name="customer[lastName]"
                                placeholder="" value="{{ old('customer.lastName', $lastName) }}" required>
                            <div class="invalid-feedback">Valid last name is required.</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="customer_email">Email </label>
                        @php
                            $email = $savedCustomerInfo->email ?? ($user->email ?? '');
                        @endphp
                        <input type="email" class="form-control" id="customer_email" name="customer[email]"
                            placeholder="you@example.com" value="{{ old('customer.email', $email) }}" required>
                        <div class="invalid-feedback">Please enter a valid email address for shipping updates.</div>
                    </div>
                    <hr class="mb-4">
                    <div class="custom-control custom-checkbox">
                        <input type="hidden" name="same_address" value="0">
                        @php
                            $sameAddress = $savedCustomerInfo->same_address ?? true;
                        @endphp
                        <input type="checkbox" class="custom-control-input" id="same-address" name="same_address"
                            value="1" {{ old('same_address', $sameAddress) ? 'checked' : '' }}>
                        @error('same_address')
                            <span class="text-danger small d-block">{{ $message }}</span>
                        @enderror
                        <label class="custom-control-label ms-1" for="same-address">Shipping address is the same as my
                            billing address</label>
                    </div>
                    <hr class="mb-4">
                    <div id="shipping-fields">
                        <h4 class="mb-3 text-dark">Shipping Address</h4>
                        <div class="mb-3">
                            <label for="shipping_address">Address</label>
                            <input type="text" class="form-control" id="shipping_address" name="shipping[address]"
                                placeholder="1234 Main St"
                                value="{{ old('shipping.address', $savedCustomerInfo->shipping_address ?? '') }}"
                                required>
                            <div class="invalid-feedback">Please enter your shipping address.</div>
                        </div>
                        <div class="mb-3">
                            <label for="shipping_address2">Address 2 <span class="text-dark">(Optional)</span></label>
                            <input type="text" class="form-control" id="shipping_address2" name="shipping[address2]"
                                placeholder="Apartment or suite"
                                value="{{ old('shipping.address2', $savedCustomerInfo->shipping_address2 ?? '') }}">
                        </div>
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="shipping_country">Country</label>
                                @php
                                    $shippingCountry = old(
                                        'shipping.country',
                                        $savedCustomerInfo->shipping_country ?? 'United States',
                                    );
                                @endphp
                                <select class="custom-select d-block w-100" id="shipping_country"
                                    name="shipping[country]" required>
                                    <option value="">Select Country</option>
                                    <option value="United States"
                                        {{ $shippingCountry == 'United States' ? 'selected' : '' }}>United States</option>
                                    {{-- <option value="Afghanistan">Afghanistan</option>
                                    <option value="Åland Islands">Åland Islands</option>
                                    <option value="Albania">Albania</option>
                                    <option value="Algeria">Algeria</option>
                                    <option value="American Samoa">American Samoa</option>
                                    <option value="Andorra">Andorra</option>
                                    <option value="Angola">Angola</option>
                                    <option value="Anguilla">Anguilla</option>
                                    <option value="Antarctica">Antarctica</option>
                                    <option value="Antigua and Barbuda">Antigua and Barbuda</option>
                                    <option value="Argentina">Argentina</option>
                                    <option value="Armenia">Armenia</option>
                                    <option value="Aruba">Aruba</option>
                                    <option value="Australia">Australia</option>
                                    <option value="Austria">Austria</option>
                                    <option value="Azerbaijan">Azerbaijan</option>
                                    <option value="Bahamas">Bahamas</option>
                                    <option value="Bahrain">Bahrain</option>
                                    <option value="Bangladesh">Bangladesh</option>
                                    <option value="Barbados">Barbados</option>
                                    <option value="Belarus">Belarus</option>
                                    <option value="Belgium">Belgium</option>
                                    <option value="Belize">Belize</option>
                                    <option value="Benin">Benin</option>
                                    <option value="Bermuda">Bermuda</option>
                                    <option value="Bhutan">Bhutan</option>
                                    <option value="Bolivia">Bolivia</option>
                                    <option value="Bosnia and Herzegovina">Bosnia and Herzegovina</option>
                                    <option value="Botswana">Botswana</option>
                                    <option value="Bouvet Island">Bouvet Island</option>
                                    <option value="Brazil">Brazil</option>
                                    <option value="British Indian Ocean Territory">British Indian Ocean Territory</option>
                                    <option value="Brunei Darussalam">Brunei Darussalam</option>
                                    <option value="Bulgaria">Bulgaria</option>
                                    <option value="Burkina Faso">Burkina Faso</option>
                                    <option value="Burundi">Burundi</option>
                                    <option value="Cambodia">Cambodia</option>
                                    <option value="Cameroon">Cameroon</option>
                                    <option value="Canada">Canada</option>
                                    <option value="Cape Verde">Cape Verde</option>
                                    <option value="Cayman Islands">Cayman Islands</option>
                                    <option value="Central African Republic">Central African Republic</option>
                                    <option value="Chad">Chad</option>
                                    <option value="Chile">Chile</option>
                                    <option value="China">China</option>
                                    <option value="Christmas Island">Christmas Island</option>
                                    <option value="Cocos (Keeling) Islands">Cocos (Keeling) Islands</option>
                                    <option value="Colombia">Colombia</option>
                                    <option value="Comoros">Comoros</option>
                                    <option value="Congo">Congo</option>
                                    <option value="Congo, The Democratic Republic of The">Congo, The Democratic Republic of
                                        The</option>
                                    <option value="Cook Islands">Cook Islands</option>
                                    <option value="Costa Rica">Costa Rica</option>
                                    <option value="Cote D'ivoire">Cote D'ivoire</option>
                                    <option value="Croatia">Croatia</option>
                                    <option value="Cuba">Cuba</option>
                                    <option value="Cyprus">Cyprus</option>
                                    <option value="Czech Republic">Czech Republic</option>
                                    <option value="Denmark">Denmark</option>
                                    <option value="Djibouti">Djibouti</option>
                                    <option value="Dominica">Dominica</option>
                                    <option value="Dominican Republic">Dominican Republic</option>
                                    <option value="Ecuador">Ecuador</option>
                                    <option value="Egypt">Egypt</option>
                                    <option value="El Salvador">El Salvador</option>
                                    <option value="Equatorial Guinea">Equatorial Guinea</option>
                                    <option value="Eritrea">Eritrea</option>
                                    <option value="Estonia">Estonia</option>
                                    <option value="Ethiopia">Ethiopia</option>
                                    <option value="Falkland Islands (Malvinas)">Falkland Islands (Malvinas)</option>
                                    <option value="Faroe Islands">Faroe Islands</option>
                                    <option value="Fiji">Fiji</option>
                                    <option value="Finland">Finland</option>
                                    <option value="France">France</option>
                                    <option value="French Guiana">French Guiana</option>
                                    <option value="French Polynesia">French Polynesia</option>
                                    <option value="French Southern Territories">French Southern Territories</option>
                                    <option value="Gabon">Gabon</option>
                                    <option value="Gambia">Gambia</option>
                                    <option value="Georgia">Georgia</option>
                                    <option value="Germany">Germany</option>
                                    <option value="Ghana">Ghana</option>
                                    <option value="Gibraltar">Gibraltar</option>
                                    <option value="Greece">Greece</option>
                                    <option value="Greenland">Greenland</option>
                                    <option value="Grenada">Grenada</option>
                                    <option value="Guadeloupe">Guadeloupe</option>
                                    <option value="Guam">Guam</option>
                                    <option value="Guatemala">Guatemala</option>
                                    <option value="Guernsey">Guernsey</option>
                                    <option value="Guinea">Guinea</option>
                                    <option value="Guinea-bissau">Guinea-bissau</option>
                                    <option value="Guyana">Guyana</option>
                                    <option value="Haiti">Haiti</option>
                                    <option value="Heard Island and Mcdonald Islands">Heard Island and Mcdonald Islands
                                    </option>
                                    <option value="Holy See (Vatican City State)">Holy See (Vatican City State)</option>
                                    <option value="Honduras">Honduras</option>
                                    <option value="Hong Kong">Hong Kong</option>
                                    <option value="Hungary">Hungary</option>
                                    <option value="Iceland">Iceland</option>
                                    <option value="India">India</option>
                                    <option value="Indonesia">Indonesia</option>
                                    <option value="Iran, Islamic Republic of">Iran, Islamic Republic of</option>
                                    <option value="Iraq">Iraq</option>
                                    <option value="Ireland">Ireland</option>
                                    <option value="Isle of Man">Isle of Man</option>
                                    <option value="Israel">Israel</option>
                                    <option value="Italy">Italy</option>
                                    <option value="Jamaica">Jamaica</option>
                                    <option value="Japan">Japan</option>
                                    <option value="Jersey">Jersey</option>
                                    <option value="Jordan">Jordan</option>
                                    <option value="Kazakhstan">Kazakhstan</option>
                                    <option value="Kenya">Kenya</option>
                                    <option value="Kiribati">Kiribati</option>
                                    <option value="Korea, Democratic People's Republic of">Korea, Democratic People's
                                        Republic of</option>
                                    <option value="Korea, Republic of">Korea, Republic of</option>
                                    <option value="Kuwait">Kuwait</option>
                                    <option value="Kyrgyzstan">Kyrgyzstan</option>
                                    <option value="Lao People's Democratic Republic">Lao People's Democratic Republic
                                    </option>
                                    <option value="Latvia">Latvia</option>
                                    <option value="Lebanon">Lebanon</option>
                                    <option value="Lesotho">Lesotho</option>
                                    <option value="Liberia">Liberia</option>
                                    <option value="Libyan Arab Jamahiriya">Libyan Arab Jamahiriya</option>
                                    <option value="Liechtenstein">Liechtenstein</option>
                                    <option value="Lithuania">Lithuania</option>
                                    <option value="Luxembourg">Luxembourg</option>
                                    <option value="Macao">Macao</option>
                                    <option value="Macedonia, The Former Yugoslav Republic of">Macedonia, The Former
                                        Yugoslav Republic of</option>
                                    <option value="Madagascar">Madagascar</option>
                                    <option value="Malawi">Malawi</option>
                                    <option value="Malaysia">Malaysia</option>
                                    <option value="Maldives">Maldives</option>
                                    <option value="Mali">Mali</option>
                                    <option value="Malta">Malta</option>
                                    <option value="Marshall Islands">Marshall Islands</option>
                                    <option value="Martinique">Martinique</option>
                                    <option value="Mauritania">Mauritania</option>
                                    <option value="Mauritius">Mauritius</option>
                                    <option value="Mayotte">Mayotte</option>
                                    <option value="Mexico">Mexico</option>
                                    <option value="Micronesia, Federated States of">Micronesia, Federated States of
                                    </option>
                                    <option value="Moldova, Republic of">Moldova, Republic of</option>
                                    <option value="Monaco">Monaco</option>
                                    <option value="Mongolia">Mongolia</option>
                                    <option value="Montenegro">Montenegro</option>
                                    <option value="Montserrat">Montserrat</option>
                                    <option value="Morocco">Morocco</option>
                                    <option value="Mozambique">Mozambique</option>
                                    <option value="Myanmar">Myanmar</option>
                                    <option value="Namibia">Namibia</option>
                                    <option value="Nauru">Nauru</option>
                                    <option value="Nepal">Nepal</option>
                                    <option value="Netherlands">Netherlands</option>
                                    <option value="Netherlands Antilles">Netherlands Antilles</option>
                                    <option value="New Caledonia">New Caledonia</option>
                                    <option value="New Zealand">New Zealand</option>
                                    <option value="Nicaragua">Nicaragua</option>
                                    <option value="Niger">Niger</option>
                                    <option value="Nigeria">Nigeria</option>
                                    <option value="Niue">Niue</option>
                                    <option value="Norfolk Island">Norfolk Island</option>
                                    <option value="Northern Mariana Islands">Northern Mariana Islands</option>
                                    <option value="Norway">Norway</option>
                                    <option value="Oman">Oman</option>
                                    <option value="Pakistan">Pakistan</option>
                                    <option value="Palau">Palau</option>
                                    <option value="Palestinian Territory, Occupied">Palestinian Territory, Occupied
                                    </option>
                                    <option value="Panama">Panama</option>
                                    <option value="Papua New Guinea">Papua New Guinea</option>
                                    <option value="Paraguay">Paraguay</option>
                                    <option value="Peru">Peru</option>
                                    <option value="Philippines">Philippines</option>
                                    <option value="Pitcairn">Pitcairn</option>
                                    <option value="Poland">Poland</option>
                                    <option value="Portugal">Portugal</option>
                                    <option value="Puerto Rico">Puerto Rico</option>
                                    <option value="Qatar">Qatar</option>
                                    <option value="Reunion">Reunion</option>
                                    <option value="Romania">Romania</option>
                                    <option value="Russian Federation">Russian Federation</option>
                                    <option value="Rwanda">Rwanda</option>
                                    <option value="Saint Helena">Saint Helena</option>
                                    <option value="Saint Kitts and Nevis">Saint Kitts and Nevis</option>
                                    <option value="Saint Lucia">Saint Lucia</option>
                                    <option value="Saint Pierre and Miquelon">Saint Pierre and Miquelon</option>
                                    <option value="Saint Vincent and The Grenadines">Saint Vincent and The Grenadines
                                    </option>
                                    <option value="Samoa">Samoa</option>
                                    <option value="San Marino">San Marino</option>
                                    <option value="Sao Tome and Principe">Sao Tome and Principe</option>
                                    <option value="Saudi Arabia">Saudi Arabia</option>
                                    <option value="Senegal">Senegal</option>
                                    <option value="Serbia">Serbia</option>
                                    <option value="Seychelles">Seychelles</option>
                                    <option value="Sierra Leone">Sierra Leone</option>
                                    <option value="Singapore">Singapore</option>
                                    <option value="Slovakia">Slovakia</option>
                                    <option value="Slovenia">Slovenia</option>
                                    <option value="Solomon Islands">Solomon Islands</option>
                                    <option value="Somalia">Somalia</option>
                                    <option value="South Africa">South Africa</option>
                                    <option value="South Georgia and The South Sandwich Islands">South Georgia and The
                                        South Sandwich Islands</option>
                                    <option value="Spain">Spain</option>
                                    <option value="Sri Lanka">Sri Lanka</option>
                                    <option value="Sudan">Sudan</option>
                                    <option value="Suriname">Suriname</option>
                                    <option value="Svalbard and Jan Mayen">Svalbard and Jan Mayen</option>
                                    <option value="Swaziland">Swaziland</option>
                                    <option value="Sweden">Sweden</option>
                                    <option value="Switzerland">Switzerland</option>
                                    <option value="Syrian Arab Republic">Syrian Arab Republic</option>
                                    <option value="Taiwan">Taiwan</option>
                                    <option value="Tajikistan">Tajikistan</option>
                                    <option value="Tanzania, United Republic of">Tanzania, United Republic of</option>
                                    <option value="Thailand">Thailand</option>
                                    <option value="Timor-leste">Timor-leste</option>
                                    <option value="Togo">Togo</option>
                                    <option value="Tokelau">Tokelau</option>
                                    <option value="Tonga">Tonga</option>
                                    <option value="Trinidad and Tobago">Trinidad and Tobago</option>
                                    <option value="Tunisia">Tunisia</option>
                                    <option value="Turkey">Turkey</option>
                                    <option value="Turkmenistan">Turkmenistan</option>
                                    <option value="Turks and Caicos Islands">Turks and Caicos Islands</option>
                                    <option value="Tuvalu">Tuvalu</option>
                                    <option value="Uganda">Uganda</option>
                                    <option value="Ukraine">Ukraine</option>
                                    <option value="United Arab Emirates">United Arab Emirates</option>
                                    <option value="United Kingdom">United Kingdom</option>
                                    <option value="United States">United States</option>
                                    <option value="United States Minor Outlying Islands">United States Minor Outlying
                                        Islands</option>
                                    <option value="Uruguay">Uruguay</option>
                                    <option value="Uzbekistan">Uzbekistan</option>
                                    <option value="Vanuatu">Vanuatu</option>
                                    <option value="Venezuela">Venezuela</option>
                                    <option value="Viet Nam">Viet Nam</option>
                                    <option value="Virgin Islands, British">Virgin Islands, British</option>
                                    <option value="Virgin Islands, U.S.">Virgin Islands, U.S.</option>
                                    <option value="Wallis and Futuna">Wallis and Futuna</option>
                                    <option value="Western Sahara">Western Sahara</option>
                                    <option value="Yemen">Yemen</option>
                                    <option value="Zambia">Zambia</option>
                                    <option value="Zimbabwe">Zimbabwe</option> --}}
                                </select>
                                <div class="invalid-feedback">Please select a valid country.</div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="shipping_state">State/Province</label>
                                <!-- Hidden field for actual form submission -->
                                @php
                                    $shippingState = old('shipping.state', $savedCustomerInfo->shipping_state ?? '');
                                @endphp
                                <input type="hidden" id="shipping_state_hidden" name="shipping[state]"
                                    value="{{ $shippingState }}">
                                <!-- US States Dropdown (shown by default for US) -->
                                <select class="custom-select d-block w-100 visible" id="shipping_state_dropdown"
                                    name="shipping_state_dropdown" required>
                                    <option value="" {{ $shippingState == '' ? 'selected' : '' }}>Select a State
                                    </option>
                                    <option value="AL">Alabama</option>
                                    <option value="AK">Alaska</option>
                                    <option value="AZ">Arizona</option>
                                    <option value="AR">Arkansas</option>
                                    <option value="CA">California</option>
                                    <option value="CO">Colorado</option>
                                    <option value="CT">Connecticut</option>
                                    <option value="DE">Delaware</option>
                                    <option value="DC">District Of Columbia</option>
                                    <option value="FL">Florida</option>
                                    <option value="GA">Georgia</option>
                                    <option value="HI">Hawaii</option>
                                    <option value="ID">Idaho</option>
                                    <option value="IL">Illinois</option>
                                    <option value="IN">Indiana</option>
                                    <option value="IA">Iowa</option>
                                    <option value="KS">Kansas</option>
                                    <option value="KY">Kentucky</option>
                                    <option value="LA">Louisiana</option>
                                    <option value="ME">Maine</option>
                                    <option value="MD">Maryland</option>
                                    <option value="MA">Massachusetts</option>
                                    <option value="MI">Michigan</option>
                                    <option value="MN">Minnesota</option>
                                    <option value="MS">Mississippi</option>
                                    <option value="MO">Missouri</option>
                                    <option value="MT">Montana</option>
                                    <option value="NE">Nebraska</option>
                                    <option value="NV">Nevada</option>
                                    <option value="NH">New Hampshire</option>
                                    <option value="NJ">New Jersey</option>
                                    <option value="NM">New Mexico</option>
                                    <option value="NY">New York</option>
                                    <option value="NC">North Carolina</option>
                                    <option value="ND">North Dakota</option>
                                    <option value="OH">Ohio</option>
                                    <option value="OK">Oklahoma</option>
                                    <option value="OR">Oregon</option>
                                    <option value="PA">Pennsylvania</option>
                                    <option value="RI">Rhode Island</option>
                                    <option value="SC">South Carolina</option>
                                    <option value="SD">South Dakota</option>
                                    <option value="TN">Tennessee</option>
                                    <option value="TX">Texas</option>
                                    <option value="UT">Utah</option>
                                    <option value="VT">Vermont</option>
                                    <option value="VA">Virginia</option>
                                    <option value="WA">Washington</option>
                                    <option value="WV">West Virginia</option>
                                    <option value="WI">Wisconsin</option>
                                    <option value="WY">Wyoming</option>
                                </select>
                                <!-- Text Input for other countries (hidden by default) -->
                                <input type="text" class="form-control hidden" id="shipping_state_input"
                                    name="shipping_state_input" placeholder="Enter state/province">
                                <div class="invalid-feedback">Please provide a valid state/province.</div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="shipping_city">City</label>
                                <input type="text" class="form-control" id="shipping_city" name="shipping[city]"
                                    placeholder="City"
                                    value="{{ old('shipping.city', $savedCustomerInfo->shipping_city ?? '') }}" required>
                                <div class="invalid-feedback">Please enter your city.</div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="shipping_zip">Zip</label>
                                <input type="text" class="form-control" id="shipping_zip" name="shipping[zip]"
                                    placeholder=""
                                    value="{{ old('shipping.zip', $savedCustomerInfo->shipping_zip ?? '') }}" required>
                                <div class="invalid-feedback">Zip code required.</div>
                            </div>
                        </div>
                    </div>
                    <div id="billing-fields" style="display:none;">
                        <h4 class="mb-3 text-dark">Billing Address</h4>
                        <div class="mb-3">
                            <label for="billing_address">Address</label>
                            <input type="text" class="form-control" id="billing_address" name="billing[address]"
                                placeholder="1234 Main St"
                                value="{{ old('billing.address', $savedCustomerInfo->billing_address ?? '') }}">
                            <div class="invalid-feedback">Please enter your billing address.</div>
                        </div>
                        <div class="mb-3">
                            <label for="billing_address2">Address 2 <span class="text-dark">(Optional)</span></label>
                            <input type="text" class="form-control" id="billing_address2" name="billing[address2]"
                                placeholder="Apartment or suite"
                                value="{{ old('billing.address2', $savedCustomerInfo->billing_address2 ?? '') }}">
                        </div>
                        <div class="mb-3">
                            <label for="billing_city">City</label>
                            <input type="text" class="form-control" id="billing_city" name="billing[city]"
                                placeholder="City"
                                value="{{ old('billing.city', $savedCustomerInfo->billing_city ?? '') }}">
                            <div class="invalid-feedback">Please enter your city.</div>
                        </div>
                        <div class="row">
                            <div class="col-md-5 mb-3">
                                <label for="billing_country">Country</label>
                                @php
                                    $billingCountry = old(
                                        'billing.country',
                                        $savedCustomerInfo->billing_country ?? 'United States',
                                    );
                                @endphp
                                <select class="custom-select d-block w-100" id="billing_country" name="billing[country]">
                                    @error('billing.country')
                                        <span class="text-danger small">{{ $message }}</span>
                                    @enderror
                                    <option value="">Choose...</option>
                                    <option value="United States"
                                        {{ $billingCountry == 'United States' ? 'selected' : '' }}>United States</option>
                                </select>
                                <div class="invalid-feedback">Please select a valid country.</div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="billing_state">State/Province</label>
                                <!-- Hidden field for actual form submission -->
                                @php
                                    $billingState = old('billing.state', $savedCustomerInfo->billing_state ?? '');
                                @endphp
                                <input type="hidden" id="billing_state_hidden" name="billing[state]"
                                    value="{{ $billingState }}">
                                <!-- US States Dropdown (shown by default for US) -->
                                <select class="custom-select d-block w-100 visible" id="billing_state_dropdown"
                                    name="billing_state_dropdown">
                                    <option value="" selected="selected">Select a State</option>
                                    <option value="AL">Alabama</option>
                                    <option value="AK">Alaska</option>
                                    <option value="AZ">Arizona</option>
                                    <option value="AR">Arkansas</option>
                                    <option value="CA">California</option>
                                    <option value="CO">Colorado</option>
                                    <option value="CT">Connecticut</option>
                                    <option value="DE">Delaware</option>
                                    <option value="DC">District Of Columbia</option>
                                    <option value="FL">Florida</option>
                                    <option value="GA">Georgia</option>
                                    <option value="HI">Hawaii</option>
                                    <option value="ID">Idaho</option>
                                    <option value="IL">Illinois</option>
                                    <option value="IN">Indiana</option>
                                    <option value="IA">Iowa</option>
                                    <option value="KS">Kansas</option>
                                    <option value="KY">Kentucky</option>
                                    <option value="LA">Louisiana</option>
                                    <option value="ME">Maine</option>
                                    <option value="MD">Maryland</option>
                                    <option value="MA">Massachusetts</option>
                                    <option value="MI">Michigan</option>
                                    <option value="MN">Minnesota</option>
                                    <option value="MS">Mississippi</option>
                                    <option value="MO">Missouri</option>
                                    <option value="MT">Montana</option>
                                    <option value="NE">Nebraska</option>
                                    <option value="NV">Nevada</option>
                                    <option value="NH">New Hampshire</option>
                                    <option value="NJ">New Jersey</option>
                                    <option value="NM">New Mexico</option>
                                    <option value="NY">New York</option>
                                    <option value="NC">North Carolina</option>
                                    <option value="ND">North Dakota</option>
                                    <option value="OH">Ohio</option>
                                    <option value="OK">Oklahoma</option>
                                    <option value="OR">Oregon</option>
                                    <option value="PA">Pennsylvania</option>
                                    <option value="RI">Rhode Island</option>
                                    <option value="SC">South Carolina</option>
                                    <option value="SD">South Dakota</option>
                                    <option value="TN">Tennessee</option>
                                    <option value="TX">Texas</option>
                                    <option value="UT">Utah</option>
                                    <option value="VT">Vermont</option>
                                    <option value="VA">Virginia</option>
                                    <option value="WA">Washington</option>
                                    <option value="WV">West Virginia</option>
                                    <option value="WI">Wisconsin</option>
                                    <option value="WY">Wyoming</option>
                                </select>
                                <!-- Text Input for other countries (hidden by default) -->
                                <input type="text" class="form-control hidden" id="billing_state_input"
                                    name="billing_state_input" placeholder="Enter state/province">
                                <div class="invalid-feedback">Please provide a valid state/province.</div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="billing_zip">Zip</label>
                                <input type="text" class="form-control" id="billing_zip" name="billing[zip]"
                                    placeholder=""
                                    value="{{ old('billing.zip', $savedCustomerInfo->billing_zip ?? '') }}">
                                <div class="invalid-feedback">Zip code required.</div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="additional_details" class="form-label">Additional Details <span
                                class="text-muted">(Optional)</span></label>
                        <textarea class="form-control" id="additional_details" name="additional_details" rows="3"
                            placeholder="Any special instructions, notes, or additional information..."></textarea>
                        <div class="invalid-feedback">Please provide valid additional details.</div>
                    </div>

                    <div class="custom-control custom-checkbox mt-2">
                        <input type="checkbox" class="custom-control-input" id="save_customer_info"
                            name="save_customer_info" value="1">
                        <label class="custom-control-label ms-1" for="save_customer_info">Save this information for future
                            checkouts</label>
                    </div>

                    <div class="custom-control custom-checkbox mt-3">
                        <input type="checkbox" class="custom-control-input" id="terms-accepted" name="terms_accepted"
                            required>
                        <label class="custom-control-label ms-1" for="terms-accepted">
                            I agree to the <a href="{{ route('terms') }}" target="_blank" class="text-primary">Terms and
                                Conditions</a> and <a href="{{ route('privacy') }}" target="_blank"
                                class="text-primary">Privacy Policy</a>
                        </label>
                        <div class="invalid-feedback">You must accept the terms and conditions to continue.</div>
                    </div>
                    <hr class="mb-4">
                    <div class="text-end">
                        <button class="btn btn-primary btn-lg" type="submit">Continue</button>
                    </div>
                </div>
            </div>

            <div class="row">

                <div class="col-8 order-md-1 col-12 billing-box mt-3">
                    <h4 class="mb-3 text-dark">Add Attachments (If Any)</h4>
                    <div id="previewContainer" class="preview-container"></div>

                    <div class="file-upload-wrapper">
                        <label for="attachmentInput" class="custom-file-label">Choose Files</label>
                        <span id="fileCountText">No files chosen</span>
                    </div>
                    <input id="attachmentInput" type="file" accept="image/*" name="attachments[]" multiple hidden>

                </div>
            </div>

            <!-- Submit Button at the end of the form -->
            <div class="row">
                <div class="col-12">
                    <hr class="mb-4">
                    <div class="text-end">
                        <button class="btn btn-primary btn-lg" type="submit">Continue</button>
                    </div>
                </div>
            </div>
        </form>

        <script>
            document.getElementById("attachmentInput").addEventListener("change", function(event) {
                const files = event.target.files;
                const previewContainer = document.getElementById("previewContainer");
                const fileCountText = document.getElementById("fileCountText");

                previewContainer.innerHTML = ""; // Clear previous previews

                if (files.length > 0) {
                    fileCountText.textContent = files.length + " file(s) selected";
                    Array.from(files).forEach(file => {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const imgElement = document.createElement("img");
                            imgElement.src = e.target.result;
                            previewContainer.appendChild(imgElement);
                        };
                        reader.readAsDataURL(file);
                    });
                } else {
                    fileCountText.textContent = "No files chosen";
                }
            });

            // Toggle billing address fields
            document.getElementById('same-address').addEventListener('change', function() {
                var billingFields = document.getElementById('billing-fields');
                var shippingCity = document.getElementById('shipping_city');
                var billingCity = document.getElementById('billing_city');

                if (this.checked) {
                    billingFields.style.display = 'none';
                    // Copy shipping city to billing city
                    if (shippingCity && billingCity) {
                        billingCity.value = shippingCity.value;
                    }
                } else {
                    billingFields.style.display = 'block';
                }
            });

            // Sync shipping city to billing city when same address is checked
            document.getElementById('shipping_city').addEventListener('input', function() {
                var sameAddress = document.getElementById('same-address');
                if (sameAddress && sameAddress.checked) {
                    var billingCity = document.getElementById('billing_city');
                    if (billingCity) {
                        billingCity.value = this.value;
                    }
                }
            });
            // On page load, set billing fields visibility
            window.addEventListener('DOMContentLoaded', function() {
                var billingFields = document.getElementById('billing-fields');
                var sameAddress = document.getElementById('same-address');
                billingFields.style.display = sameAddress.checked ? 'none' : 'block';

                // Initialize state field visibility
                initializeStateFields();
            });

            // Initialize state fields function
            function initializeStateFields() {
                console.log('initializeStateFields called');

                // Shipping address
                var shippingCountry = document.getElementById('shipping_country');
                var shippingDropdown = document.getElementById('shipping_state_dropdown');
                var shippingInput = document.getElementById('shipping_state_input');

                console.log('Shipping elements:', {
                    shippingCountry,
                    shippingDropdown,
                    shippingInput
                });

                if (shippingCountry && shippingDropdown && shippingInput) {
                    console.log('Setting up shipping state field');
                    // Set initial state
                    updateShippingStateField();

                    // Add event listener
                    shippingCountry.addEventListener('change', function() {
                        console.log('Shipping country changed to:', shippingCountry.value);
                        updateShippingStateField();
                    });
                } else {
                    console.error('Missing shipping elements');
                }

                // Billing address
                var billingCountry = document.getElementById('billing_country');
                var billingDropdown = document.getElementById('billing_state_dropdown');
                var billingInput = document.getElementById('billing_state_input');

                console.log('Billing elements:', {
                    billingCountry,
                    billingDropdown,
                    billingInput
                });

                if (billingCountry && billingDropdown && billingInput) {
                    console.log('Setting up billing state field');
                    // Set initial state
                    updateBillingStateField();

                    // Add event listener
                    billingCountry.addEventListener('change', function() {
                        console.log('Billing country changed to:', billingCountry.value);
                        updateBillingStateField();
                    });
                } else {
                    console.error('Missing billing elements');
                }
            }

            // Update shipping state field visibility
            function updateShippingStateField() {
                var country = document.getElementById('shipping_country');
                var dropdown = document.getElementById('shipping_state_dropdown');
                var input = document.getElementById('shipping_state_input');

                console.log('updateShippingStateField called');
                console.log('Country value:', country ? country.value : 'country not found');
                console.log('Dropdown element:', dropdown);
                console.log('Input element:', input);

                if (country && dropdown && input) {
                    if (country.value === 'United States') {
                        console.log('Setting US state - showing dropdown, hiding input');
                        dropdown.classList.remove('hidden');
                        dropdown.classList.add('visible');
                        input.classList.remove('visible');
                        input.classList.add('hidden');
                        dropdown.required = true;
                        input.required = false;
                        input.value = '';
                    } else {
                        console.log('Setting non-US state - hiding dropdown, showing input');
                        dropdown.classList.remove('visible');
                        dropdown.classList.add('hidden');
                        input.classList.remove('hidden');
                        input.classList.add('visible');
                        dropdown.required = false;
                        input.required = true;
                        dropdown.value = '';
                    }
                } else {
                    console.error('Missing elements:', {
                        country,
                        dropdown,
                        input
                    });
                }
            }

            // Update billing state field visibility
            function updateBillingStateField() {
                var country = document.getElementById('billing_country');
                var dropdown = document.getElementById('billing_state_dropdown');
                var input = document.getElementById('billing_state_input');

                if (country && dropdown && input) {
                    if (country.value === 'United States') {
                        dropdown.classList.remove('hidden');
                        dropdown.classList.add('visible');
                        input.classList.remove('visible');
                        input.classList.add('hidden');
                        dropdown.required = true;
                        input.required = false;
                        input.value = '';
                    } else {
                        dropdown.classList.remove('visible');
                        dropdown.classList.add('hidden');
                        input.classList.remove('hidden');
                        input.classList.add('visible');
                        dropdown.required = false;
                        input.required = true;
                        dropdown.value = '';
                    }
                }
            }


            // Form validation and submission
            document.getElementById('checkoutForm').addEventListener('submit', function(e) {
                e.preventDefault();

                // Clear previous validation states
                clearValidationStates();

                var isValid = true;
                var firstInvalidField = null;

                // Validate required fields
                var requiredFields = [{
                        id: 'customer_firstName',
                        name: 'First Name'
                    },
                    {
                        id: 'customer_lastName',
                        name: 'Last Name'
                    },
                    {
                        id: 'customer_email',
                        name: 'Email'
                    },
                    {
                        id: 'shipping_address',
                        name: 'Address'
                    },
                    {
                        id: 'shipping_city',
                        name: 'City'
                    },
                    {
                        id: 'shipping_country',
                        name: 'Country'
                    },
                    {
                        id: 'shipping_zip',
                        name: 'Zip Code'
                    }
                ];

                // Check shipping state field
                var shippingCountry = document.getElementById('shipping_country');
                var shippingDropdown = document.getElementById('shipping_state_dropdown');
                var shippingInput = document.getElementById('shipping_state_input');
                var shippingHidden = document.getElementById('shipping_state_hidden');

                if (shippingCountry && shippingDropdown && shippingInput && shippingHidden) {
                    if (shippingCountry.value === 'United States') {
                        // Copy dropdown value to hidden field
                        shippingHidden.value = shippingDropdown.value;
                        if (!shippingDropdown.value) {
                            showFieldError(shippingDropdown, 'Please select a state');
                            isValid = false;
                            if (!firstInvalidField) firstInvalidField = shippingDropdown;
                        }
                    } else {
                        // Copy input value to hidden field
                        shippingHidden.value = shippingInput.value;
                        if (!shippingInput.value) {
                            showFieldError(shippingInput, 'Please enter state/province');
                            isValid = false;
                            if (!firstInvalidField) firstInvalidField = shippingInput;
                        }
                    }
                }

                // Check billing state field if billing address is different
                var sameAddress = document.getElementById('same-address');
                if (sameAddress && !sameAddress.checked) {
                    // Validate billing city
                    var billingCity = document.getElementById('billing_city');
                    if (billingCity && !billingCity.value.trim()) {
                        showFieldError(billingCity, 'Please enter your city');
                        isValid = false;
                        if (!firstInvalidField) firstInvalidField = billingCity;
                    }

                    var billingCountry = document.getElementById('billing_country');
                    var billingDropdown = document.getElementById('billing_state_dropdown');
                    var billingInput = document.getElementById('billing_state_input');
                    var billingHidden = document.getElementById('billing_state_hidden');

                    if (billingCountry && billingDropdown && billingInput && billingHidden) {
                        if (billingCountry.value === 'United States') {
                            // Copy dropdown value to hidden field
                            billingHidden.value = billingDropdown.value;
                            if (!billingDropdown.value) {
                                showFieldError(billingDropdown, 'Please select a state');
                                isValid = false;
                                if (!firstInvalidField) firstInvalidField = billingDropdown;
                            }
                        } else {
                            // Copy input value to hidden field
                            billingHidden.value = billingInput.value;
                            if (!billingInput.value) {
                                showFieldError(billingInput, 'Please enter state/province');
                                isValid = false;
                                if (!firstInvalidField) firstInvalidField = billingInput;
                            }
                        }
                    }
                }

                // Validate other required fields
                requiredFields.forEach(function(field) {
                    var element = document.getElementById(field.id);
                    if (element && !element.value.trim()) {
                        showFieldError(element, field.name + ' is required');
                        isValid = false;
                        if (!firstInvalidField) firstInvalidField = element;
                    }
                });

                // Validate email format
                var emailField = document.getElementById('customer_email');
                if (emailField && emailField.value) {
                    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(emailField.value)) {
                        showFieldError(emailField, 'Please enter a valid email address');
                        isValid = false;
                        if (!firstInvalidField) firstInvalidField = emailField;
                    }
                }

                // Validate terms and conditions acceptance
                var termsCheckbox = document.getElementById('terms-accepted');
                if (termsCheckbox && !termsCheckbox.checked) {
                    showFieldError(termsCheckbox, 'You must accept the terms and conditions to continue');
                    isValid = false;
                    if (!firstInvalidField) firstInvalidField = termsCheckbox;
                }

                if (isValid) {
                    // Form is valid, submit it
                    this.submit();
                } else {
                    // Show error message and focus first invalid field
                    showFormError('Please fill in all required fields correctly.');
                    if (firstInvalidField) {
                        firstInvalidField.focus();
                        firstInvalidField.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    }
                }
            });

            // Helper functions for validation
            function showFieldError(field, message) {
                field.classList.add('is-invalid');
                var feedback = field.parentNode.querySelector('.invalid-feedback');
                if (feedback) {
                    feedback.textContent = message;
                    feedback.style.display = 'block';
                }
            }

            function clearValidationStates() {
                var invalidFields = document.querySelectorAll('.is-invalid');
                invalidFields.forEach(function(field) {
                    field.classList.remove('is-invalid');
                });

                var errorMessages = document.querySelectorAll('.invalid-feedback');
                errorMessages.forEach(function(message) {
                    message.style.display = 'none';
                });

                var formError = document.getElementById('formError');
                if (formError) {
                    formError.remove();
                }
            }

            function showFormError(message) {
                var form = document.getElementById('checkoutForm');
                var existingError = document.getElementById('formError');
                if (existingError) {
                    existingError.remove();
                }

                var errorDiv = document.createElement('div');
                errorDiv.id = 'formError';
                errorDiv.className = 'alert alert-danger mt-3';
                errorDiv.innerHTML = '<i class="fa fa-exclamation-triangle me-2"></i>' + message;

                form.insertBefore(errorDiv, form.firstChild);
            }
        </script>

        <!-- Disable tourguide on checkout page -->
        <script>
            // Disable tourguide to prevent errors
            if (typeof tourguide !== 'undefined') {
                tourguide = null;
            }
            if (typeof Tourguide !== 'undefined') {
                Tourguide = function() {
                    this.start = function() {
                        console.log('Tour guide disabled on checkout page');
                    };
                };
            }

            // Price calculation based on customer selections from cart
            function updateCheckoutPrice() {
                const cartData = @json($productOptions);
                const cartAmount = {{ $cartItem->amount ?? 0 }};

                console.log('=== CHECKOUT PRICE UPDATE ===');
                console.log('Cart Data:', cartData);
                console.log('Cart Amount:', cartAmount);

                // Determine the price to display
                // Priority: cartData.calculatedPrice > cartAmount > 0
                let displayPrice = 0;

                if (cartData && cartData.calculatedPrice) {
                    displayPrice = parseFloat(cartData.calculatedPrice);
                } else if (cartAmount && cartAmount > 0) {
                    displayPrice = parseFloat(cartAmount);
                }

                console.log('Display Price:', displayPrice);

                // Update price display - but only if we have a valid price
                if (displayPrice > 0 && !isNaN(displayPrice)) {
                    // Price is already displayed from PHP in the template
                    // This function is for any additional dynamic updates
                    console.log('Price is valid:', displayPrice);
                } else {
                    console.warn('Invalid price detected, using cart amount as fallback');
                }

                console.log('Cart selections:', {
                    goldType: cartData?.goldType,
                    goldKarat: cartData?.goldKarat,
                    ringSize: cartData?.ringSize,
                    quality: cartData?.quality,
                    diamondShape: cartData?.diamondShape,
                    centerStoneCarat: cartData?.centerStoneCarat,
                    totalCaratWeight: cartData?.totalCaratWeight,
                    commission: cartData?.commission
                });
            }

            // Initialize price calculation on page load
            document.addEventListener('DOMContentLoaded', function() {
                updateCheckoutPrice();

                // Pre-select shipping state if saved
                @if (isset($savedCustomerInfo) && $savedCustomerInfo->shipping_state)
                    var shippingState = '{{ $savedCustomerInfo->shipping_state }}';
                    var shippingDropdown = document.getElementById('shipping_state_dropdown');
                    if (shippingDropdown && shippingState) {
                        shippingDropdown.value = shippingState;
                        document.getElementById('shipping_state_hidden').value = shippingState;
                    }
                @endif

                // Pre-fill billing fields if saved and not same address
                @if (isset($savedCustomerInfo) && !$savedCustomerInfo->same_address)
                    document.getElementById('same-address').checked = false;
                    var billingFields = document.getElementById('billing-fields');
                    if (billingFields) {
                        billingFields.style.display = 'block';
                    }

                    // Pre-select billing state if saved
                    @if ($savedCustomerInfo->billing_state)
                        var billingState = '{{ $savedCustomerInfo->billing_state }}';
                        var billingDropdown = document.getElementById('billing_state_dropdown');
                        if (billingDropdown && billingState) {
                            billingDropdown.value = billingState;
                            document.getElementById('billing_state_hidden').value = billingState;
                        }
                    @endif
                @else
                    // If same address, copy shipping city to billing city
                    var shippingCity = document.getElementById('shipping_city');
                    var billingCity = document.getElementById('billing_city');
                    var sameAddress = document.getElementById('same-address');
                    if (sameAddress && sameAddress.checked && shippingCity && billingCity) {
                        billingCity.value = shippingCity.value;
                    }
                @endif
            });
        </script>

    @endsection
