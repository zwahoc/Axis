<!-- Add Address Modal (Checkout) -->
<div id="checkoutAddAddressModal"
    style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.8); z-index: 9999; justify-content: center; align-items: center; padding: 20px;">
    <div
        style="background: #ffffff; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; border-radius: 0; position: relative; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);">

        <!-- Modal Header -->
        <div
            style="background: #000000; color: #ffffff; padding: 24px 30px; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 10;">
            <h2 style="margin: 0; font-size: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                <i class="fas fa-plus-circle"></i> Add New Address
            </h2>
            <button onclick="closeCheckoutAddAddressModal()"
                style="background: none; border: none; color: #ffffff; font-size: 24px; cursor: pointer; padding: 0; line-height: 1; transition: transform 0.2s;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div style="padding: 30px;">
            <!-- Error Message -->
            <div id="checkout-add-address-error"
                style="display: none; background: #ffebee; border-left: 4px solid #ff0000; padding: 16px; margin-bottom: 24px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-exclamation-circle" style="color: #ff0000; font-size: 20px;"></i>
                    <span id="checkout-add-address-error-text"
                        style="color: #ff0000; font-size: 14px; font-weight: 600;"></span>
                </div>
            </div>

            <!-- Success Message -->
            <div id="checkout-add-address-success"
                style="display: none; background: #e8f5e9; border-left: 4px solid #4caf50; padding: 16px; margin-bottom: 24px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-check-circle" style="color: #4caf50; font-size: 20px;"></i>
                    <span style="color: #4caf50; font-size: 14px; font-weight: 600;">Address added successfully!</span>
                </div>
            </div>

            <form id="checkoutAddAddressForm">
                <!-- Recipient Name -->
                <div style="margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Recipient Name *
                    </label>
                    <input type="text" id="checkout-add-name" name="Name" required placeholder="e.g., John Doe"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;">
                </div>

                <!-- Contact Number -->
                <div style="margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Contact Number *
                    </label>
                    <input type="tel" id="checkout-add-contact" name="ContactNo" required
                        placeholder="e.g., +60123456789"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;">
                    <small style="display: block; margin-top: 6px; font-size: 12px; color: #757575;">
                        Format: +60123456789 (8-20 characters)
                    </small>
                </div>

                <!-- Address Line 1 -->
                <div style="margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Address Line 1 *
                    </label>
                    <input type="text" id="checkout-add-address1" name="Address1" required
                        placeholder="House number, street, city"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;">
                    <small style="display: block; margin-top: 6px; font-size: 12px; color: #757575;">
                        Example: 123 Jalan Bukit Bintang, Kuala Lumpur
                    </small>
                </div>

                <!-- Address Line 2 -->
                <div style="margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Address Line 2 (Optional)
                    </label>
                    <input type="text" id="checkout-add-address2" name="Address2" placeholder="Unit, floor, building"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;">
                    <small style="display: block; margin-top: 6px; font-size: 12px; color: #757575;">
                        Example: Unit 5-2, Level 5
                    </small>
                </div>

                <!-- Address Line 3 -->
                <div style="margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Address Line 3 (Optional)
                    </label>
                    <input type="text" id="checkout-add-address3" name="Address3"
                        placeholder="Landmarks, additional info"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;">
                    <small style="display: block; margin-top: 6px; font-size: 12px; color: #757575;">
                        Example: Near KLCC Tower
                    </small>
                </div>

                <!-- Postcode and State Row -->
                <div style="display: flex; gap: 16px; margin-bottom: 24px;">
                    <!-- Postcode -->
                    <div style="flex: 1;">
                        <label
                            style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                            Postcode *
                        </label>
                        <input type="text" id="checkout-add-postcode" name="Postcode" required maxlength="5"
                            placeholder="e.g., 50000"
                            style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;">
                    </div>

                    <!-- State -->
                    <div style="flex: 2;">
                        <label
                            style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                            State *
                        </label>
                        <select id="checkout-add-state" name="State" required
                            style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box; background: #ffffff;">
                            <option value="">Select State</option>
                            <option value="Johor">Johor</option>
                            <option value="Kedah">Kedah</option>
                            <option value="Kelantan">Kelantan</option>
                            <option value="Kuala Lumpur">Kuala Lumpur</option>
                            <option value="Labuan">Labuan</option>
                            <option value="Melaka">Melaka</option>
                            <option value="Negeri Sembilan">Negeri Sembilan</option>
                            <option value="Pahang">Pahang</option>
                            <option value="Penang">Penang</option>
                            <option value="Perak">Perak</option>
                            <option value="Perlis">Perlis</option>
                            <option value="Putrajaya">Putrajaya</option>
                            <option value="Sabah">Sabah</option>
                            <option value="Sarawak">Sarawak</option>
                            <option value="Selangor">Selangor</option>
                            <option value="Terengganu">Terengganu</option>
                        </select>
                    </div>
                </div>

                <!-- Country -->
                <div style="margin-bottom: 24px;">
                    <label
                        style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Country *
                    </label>
                    <input type="text" id="checkout-add-country" name="Country" required value="Malaysia" readonly
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box; background: #f5f5f5;">
                </div>

                <!-- Set as Default Checkbox -->
                <div style="margin-bottom: 30px; padding: 16px; background: #f5f5f5; border-left: 4px solid #000000;">
                    <label style="display: flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" id="checkout-add-is-default" name="IsDefault"
                            style="width: 20px; height: 20px; cursor: pointer; margin-right: 12px;">
                        <span style="font-size: 14px; font-weight: 600; color: #000000;">
                            Set as default delivery address
                        </span>
                    </label>
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 12px; padding-top: 20px; border-top: 2px solid #e5e5e5;">
                    <button type="button" onclick="closeCheckoutAddAddressModal()"
                        style="flex: 1; background: #ffffff; color: #000000; border: 2px solid #e5e5e5; padding: 14px 24px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                        Cancel
                    </button>
                    <button type="submit" id="checkout-add-address-submit-btn"
                        style="flex: 2; background: #000000; color: #ffffff; border: none; padding: 14px 24px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; position: relative;">
                        <span id="checkout-add-address-btn-text">
                            <i class="fas fa-save"></i> Save Address
                        </span>
                        <span id="checkout-add-address-btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Saving...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    /* Add Address Modal Styles (Checkout) */
    #checkoutAddAddressModal input:focus,
    #checkoutAddAddressModal select:focus {
        outline: none;
        border-color: #000000 !important;
    }

    #checkoutAddAddressModal input::placeholder {
        color: #bdbdbd;
        font-weight: 400;
    }

    #checkoutAddAddressModal button:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }

    #checkoutAddAddressModal button:active {
        transform: translateY(0);
    }

    /* Scrollbar styling */
    #checkoutAddAddressModal>div {
        scrollbar-width: thin;
        scrollbar-color: #000000 #e5e5e5;
    }

    #checkoutAddAddressModal>div::-webkit-scrollbar {
        width: 8px;
    }

    #checkoutAddAddressModal>div::-webkit-scrollbar-track {
        background: #e5e5e5;
    }

    #checkoutAddAddressModal>div::-webkit-scrollbar-thumb {
        background: #000000;
        border-radius: 0;
    }
</style>

<script>
    /**
     * Open Add Address Modal (Checkout)
     */
    function openCheckoutAddAddressModal() {
        console.log('📝 Opening checkout add address modal');
        $('#checkoutAddAddressModal').css('display', 'flex');
        $('#checkoutAddAddressForm')[0].reset();
        $('#checkout-add-address-error').hide();
        $('#checkout-add-address-success').hide();
    }

    /**
     * Close Add Address Modal (Checkout)
     */
    function closeCheckoutAddAddressModal() {
        console.log('❌ Closing checkout add address modal');
        $('#checkoutAddAddressModal').hide();
        $('#checkoutAddAddressForm')[0].reset();
    }

    /**
     * Show error message in add modal
     */
    function showCheckoutAddAddressError(message) {
        $('#checkout-add-address-error-text').text(message);
        $('#checkout-add-address-error').show();
        setTimeout(() => $('#checkout-add-address-error').fadeOut(), 5000);
    }

    /**
     * Handle Add Address Form Submit (Checkout)
     */
    $('#checkoutAddAddressForm').on('submit', function (e) {
        e.preventDefault();
        console.log('💾 Checkout add address form submitted');

        // Show loading state
        $('#checkout-add-address-submit-btn').prop('disabled', true);
        $('#checkout-add-address-btn-text').hide();
        $('#checkout-add-address-btn-spinner').show();
        $('#checkout-add-address-error').hide();
        $('#checkout-add-address-success').hide();

        // Prepare data
        const formData = {
            Name: $('#checkout-add-name').val().trim(),
            ContactNo: $('#checkout-add-contact').val().trim(),
            Address1: $('#checkout-add-address1').val().trim(),
            Address2: $('#checkout-add-address2').val().trim(),
            Address3: $('#checkout-add-address3').val().trim(),
            Postcode: $('#checkout-add-postcode').val().trim(),
            State: $('#checkout-add-state').val(),
            Country: $('#checkout-add-country').val().trim(),
            IsDefault: $('#checkout-add-is-default').is(':checked') ? 1 : 0
        };

        console.log('📤 Sending data:', formData);

        // Track start time for minimum loading display
        var startTime = Date.now();
        var minLoadingTime = 800; // ms

        $.ajax({
            url: '/Axis/api/addresses',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(formData),
            success: function (response) {
                console.log('✅ Add response:', response);

                // Store response for delayed processing
                window._addAddressResponse = { success: true, response: response };
            },
            error: function (xhr, status, error) {
                console.error('❌ Add error:', error, xhr.responseText);
                window._addAddressResponse = { success: false, xhr: xhr, error: error };
            },
            complete: function () {
                // Ensure minimum loading time
                var elapsed = Date.now() - startTime;
                var remainingTime = Math.max(0, minLoadingTime - elapsed);

                setTimeout(function () {
                    // Reset button state
                    $('#checkout-add-address-submit-btn').prop('disabled', false);
                    $('#checkout-add-address-btn-text').show();
                    $('#checkout-add-address-btn-spinner').hide();

                    if (window._addAddressResponse && window._addAddressResponse.success) {
                        var response = window._addAddressResponse.response;

                        if (response.success) {
                            // Show success message
                            $('#checkout-add-address-success').show();

                            // API returns { data: { AddressID: xxx } }, construct full address from form data
                            var newAddressId = (response.data && response.data.AddressID) || response.address_id || Date.now();

                            var newAddress = {
                                AddressID: newAddressId,
                                Name: formData.Name,
                                ContactNo: formData.ContactNo,
                                Address1: formData.Address1,
                                Address2: formData.Address2 || '',
                                Address3: formData.Address3 || '',
                                Postcode: formData.Postcode,
                                State: formData.State,
                                Country: formData.Country,
                                IsDefault: formData.IsDefault
                            };

                            console.log('📦 New address object:', newAddress);

                            // Close modal and call callback after showing success briefly
                            setTimeout(() => {
                                closeCheckoutAddAddressModal();
                                if (typeof window.onAddressAdded === 'function') {
                                    window.onAddressAdded(newAddress);
                                }
                            }, 500);
                        } else {
                            showCheckoutAddAddressError(response.message || 'Failed to add address');
                        }
                    } else if (window._addAddressResponse) {
                        var xhr = window._addAddressResponse.xhr;
                        var errorMessage = 'Failed to add address. Please try again.';
                        try {
                            var errorResponse = JSON.parse(xhr.responseText);
                            errorMessage = errorResponse.message || errorMessage;
                        } catch (e) { }
                        showCheckoutAddAddressError(errorMessage);
                    }

                    delete window._addAddressResponse;
                }, remainingTime);
            }
        });
    });

    // Close modal when clicking outside
    $('#checkoutAddAddressModal').on('click', function (e) {
        if (e.target === this) {
            closeCheckoutAddAddressModal();
        }
    });
</script>