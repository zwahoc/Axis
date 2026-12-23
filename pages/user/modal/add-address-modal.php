<!-- Add Address Modal -->
<div id="addAddressModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.8); z-index: 9999; justify-content: center; align-items: center; padding: 20px;">
    <div style="background: #ffffff; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; border-radius: 0; position: relative; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);">
        
        <!-- Modal Header -->
        <div style="background: #000000; color: #ffffff; padding: 24px 30px; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 10;">
            <h2 style="margin: 0; font-size: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                <i class="fas fa-plus-circle"></i> Add New Address
            </h2>
            <button onclick="closeAddAddressModal()" style="background: none; border: none; color: #ffffff; font-size: 24px; cursor: pointer; padding: 0; line-height: 1; transition: transform 0.2s;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div style="padding: 30px;">
            <!-- Error Message -->
            <div id="add-address-error" style="display: none; background: #ffebee; border-left: 4px solid #ff0000; padding: 16px; margin-bottom: 24px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-exclamation-circle" style="color: #ff0000; font-size: 20px;"></i>
                    <span id="add-address-error-text" style="color: #ff0000; font-size: 14px; font-weight: 600;"></span>
                </div>
            </div>

            <!-- Success Message -->
            <div id="add-address-success" style="display: none; background: #e8f5e9; border-left: 4px solid #4caf50; padding: 16px; margin-bottom: 24px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-check-circle" style="color: #4caf50; font-size: 20px;"></i>
                    <span style="color: #4caf50; font-size: 14px; font-weight: 600;">Address added successfully!</span>
                </div>
            </div>

            <form id="addAddressForm">
                <!-- Recipient Name -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Recipient Name *
                    </label>
                    <input 
                        type="text" 
                        id="add-name" 
                        name="Name"
                        required
                        placeholder="e.g., John Doe"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;"
                    >
                </div>

                <!-- Contact Number -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Contact Number *
                    </label>
                    <input 
                        type="tel" 
                        id="add-contact" 
                        name="ContactNo"
                        required
                        placeholder="e.g., +60123456789"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;"
                    >
                    <small style="display: block; margin-top: 6px; font-size: 12px; color: #757575;">
                        Format: +60123456789 (8-20 characters)
                    </small>
                </div>

                <!-- Address Line 1 -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Address Line 1 *
                    </label>
                    <input 
                        type="text" 
                        id="add-address1" 
                        name="Address1"
                        required
                        placeholder="House number, street, city"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;"
                    >
                    <small style="display: block; margin-top: 6px; font-size: 12px; color: #757575;">
                        Example: 123 Jalan Bukit Bintang, Kuala Lumpur
                    </small>
                </div>

                <!-- Address Line 2 -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Address Line 2 (Optional)
                    </label>
                    <input 
                        type="text" 
                        id="add-address2" 
                        name="Address2"
                        placeholder="Unit, floor, building"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;"
                    >
                    <small style="display: block; margin-top: 6px; font-size: 12px; color: #757575;">
                        Example: Unit 5-2, Level 5
                    </small>
                </div>

                <!-- Address Line 3 -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Address Line 3 (Optional)
                    </label>
                    <input 
                        type="text" 
                        id="add-address3" 
                        name="Address3"
                        placeholder="Landmarks, additional info"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;"
                    >
                    <small style="display: block; margin-top: 6px; font-size: 12px; color: #757575;">
                        Example: Near KLCC Tower
                    </small>
                </div>

                <!-- Postcode and State Row -->
                <div style="display: flex; gap: 16px; margin-bottom: 24px;">
                    <!-- Postcode -->
                    <div style="flex: 1;">
                        <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                            Postcode *
                        </label>
                        <input 
                            type="text" 
                            id="add-postcode" 
                            name="Postcode"
                            required
                            maxlength="5"
                            placeholder="e.g., 50000"
                            style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box;"
                        >
                    </div>

                    <!-- State -->
                    <div style="flex: 2;">
                        <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                            State *
                        </label>
                        <select 
                            id="add-state" 
                            name="State"
                            required
                            style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box; background: #ffffff;"
                        >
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
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Country *
                    </label>
                    <input 
                        type="text" 
                        id="add-country" 
                        name="Country"
                        required
                        value="Malaysia"
                        readonly
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box; background: #f5f5f5;"
                    >
                </div>

                <!-- Set as Default Checkbox -->
                <div style="margin-bottom: 30px; padding: 16px; background: #f5f5f5; border-left: 4px solid #000000;">
                    <label style="display: flex; align-items: center; cursor: pointer;">
                        <input 
                            type="checkbox" 
                            id="add-is-default" 
                            name="IsDefault"
                            style="width: 20px; height: 20px; cursor: pointer; margin-right: 12px;"
                        >
                        <span style="font-size: 14px; font-weight: 600; color: #000000;">
                            Set as default delivery address
                        </span>
                    </label>
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 12px; padding-top: 20px; border-top: 2px solid #e5e5e5;">
                    <button 
                        type="button" 
                        onclick="closeAddAddressModal()"
                        style="flex: 1; background: #ffffff; color: #000000; border: 2px solid #e5e5e5; padding: 14px 24px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;"
                    >
                        Cancel
                    </button>
                    <button 
                        type="submit" 
                        id="add-address-submit-btn"
                        style="flex: 2; background: #000000; color: #ffffff; border: none; padding: 14px 24px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; position: relative;"
                    >
                        <span id="add-address-btn-text">
                            <i class="fas fa-save"></i> Save Address
                        </span>
                        <span id="add-address-btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Saving...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Add Address Modal Styles */
#addAddressModal input:focus,
#addAddressModal select:focus {
    outline: none;
    border-color: #000000 !important;
}

#addAddressModal input::placeholder {
    color: #bdbdbd;
    font-weight: 400;
}

#addAddressModal button:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

#addAddressModal button:active {
    transform: translateY(0);
}

/* Scrollbar styling */
#addAddressModal > div {
    scrollbar-width: thin;
    scrollbar-color: #000000 #e5e5e5;
}

#addAddressModal > div::-webkit-scrollbar {
    width: 8px;
}

#addAddressModal > div::-webkit-scrollbar-track {
    background: #e5e5e5;
}

#addAddressModal > div::-webkit-scrollbar-thumb {
    background: #000000;
    border-radius: 0;
}
</style>

<script>
/**
 * Open Add Address Modal
 */
function openAddAddressModal() {
    console.log('📝 Opening add address modal');
    $('#addAddressModal').css('display', 'flex');
    $('#addAddressForm')[0].reset();
    $('#add-address-error').hide();
    $('#add-address-success').hide();
}

/**
 * Close Add Address Modal
 */
function closeAddAddressModal() {
    console.log('❌ Closing add address modal');
    $('#addAddressModal').hide();
    $('#addAddressForm')[0].reset();
}

/**
 * Show error message in add modal
 */
function showAddAddressError(message) {
    $('#add-address-error-text').text(message);
    $('#add-address-error').show();
    setTimeout(() => $('#add-address-error').fadeOut(), 5000);
}

/**
 * Handle Add Address Form Submit
 */
$('#addAddressForm').on('submit', function(e) {
    e.preventDefault();
    console.log('💾 Add address form submitted');
    
    // Show loading state
    $('#add-address-submit-btn').prop('disabled', true);
    $('#add-address-btn-text').hide();
    $('#add-address-btn-spinner').show();
    $('#add-address-error').hide();
    $('#add-address-success').hide();
    
    // Prepare data
    const formData = {
        Name: $('#add-name').val().trim(),
        ContactNo: $('#add-contact').val().trim(),
        Address1: $('#add-address1').val().trim(),
        Address2: $('#add-address2').val().trim(),
        Address3: $('#add-address3').val().trim(),
        Postcode: $('#add-postcode').val().trim(),
        State: $('#add-state').val(),
        Country: $('#add-country').val().trim(),
        IsDefault: $('#add-is-default').is(':checked') ? 1 : 0
    };
    
    console.log('� Sending data:', formData);
    
    // Submit to API
    $.ajax({
        url: '/Axis/api/addresses',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(formData),
        success: function(response) {
            console.log('✅ Add response:', response);
            
            // Reset button state
            $('#add-address-submit-btn').prop('disabled', false);
            $('#add-address-btn-text').show();
            $('#add-address-btn-spinner').hide();
            
            if (response.success) {
                // Show success message
                $('#add-address-success').show();
                
                // Close modal and reload addresses after 1 second
                setTimeout(() => {
                    closeAddAddressModal();
                    if (typeof loadAddresses === 'function') {
                        loadAddresses();
                    }
                }, 1000);
            } else {
                showAddAddressError(response.message || 'Failed to add address');
            }
        },
        error: function(xhr, status, error) {
            console.error('❌ Add error:', error, xhr.responseText);
            
            // Reset button state
            $('#add-address-submit-btn').prop('disabled', false);
            $('#add-address-btn-text').show();
            $('#add-address-btn-spinner').hide();
            
            // Try to parse error response
            let errorMessage = 'Failed to add address. Please try again.';
            try {
                const errorResponse = JSON.parse(xhr.responseText);
                errorMessage = errorResponse.message || errorMessage;
            } catch (e) {
                console.error('Failed to parse error response:', e);
            }
            
            showAddAddressError(errorMessage);
        }
    });
});

// Close modal when clicking outside
$('#addAddressModal').on('click', function(e) {
    if (e.target === this) {
        closeAddAddressModal();
    }
});
</script>
