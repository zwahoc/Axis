<!-- Edit Address Modal -->
<div id="editAddressModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.8); z-index: 9999; justify-content: center; align-items: center; padding: 20px;">
    <div style="background: #ffffff; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; border-radius: 0; position: relative; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);">
        
        <!-- Modal Header -->
        <div style="background: #000000; color: #ffffff; padding: 24px 30px; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 10;">
            <h2 style="margin: 0; font-size: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                <i class="fas fa-edit"></i> Edit Address
            </h2>
            <button onclick="closeEditAddressModal()" style="background: none; border: none; color: #ffffff; font-size: 24px; cursor: pointer; padding: 0; line-height: 1; transition: transform 0.2s;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div style="padding: 30px;">
            <!-- Error Message -->
            <div id="edit-address-error" style="display: none; background: #ffebee; border-left: 4px solid #ff0000; padding: 16px; margin-bottom: 24px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-exclamation-circle" style="color: #ff0000; font-size: 20px;"></i>
                    <span id="edit-address-error-text" style="color: #ff0000; font-size: 14px; font-weight: 600;"></span>
                </div>
            </div>

            <!-- Success Message -->
            <div id="edit-address-success" style="display: none; background: #e8f5e9; border-left: 4px solid #4caf50; padding: 16px; margin-bottom: 24px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-check-circle" style="color: #4caf50; font-size: 20px;"></i>
                    <span style="color: #4caf50; font-size: 14px; font-weight: 600;">Address updated successfully!</span>
                </div>
            </div>

            <form id="editAddressForm">
                <input type="hidden" id="edit-address-id" name="AddressID">
                
                <!-- Recipient Name -->
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Recipient Name *
                    </label>
                    <input 
                        type="text" 
                        id="edit-name" 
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
                        id="edit-contact" 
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
                        id="edit-address1" 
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
                        id="edit-address2" 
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
                        id="edit-address3" 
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
                            id="edit-postcode" 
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
                            id="edit-state" 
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
                        id="edit-country" 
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
                            id="edit-is-default" 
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
                        onclick="closeEditAddressModal()"
                        style="flex: 1; background: #ffffff; color: #000000; border: 2px solid #e5e5e5; padding: 14px 24px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;"
                    >
                        Cancel
                    </button>
                    <button 
                        type="submit" 
                        id="edit-address-submit-btn"
                        style="flex: 2; background: #000000; color: #ffffff; border: none; padding: 14px 24px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s ease; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; position: relative;"
                    >
                        <span id="edit-address-btn-text">
                            <i class="fas fa-save"></i> Update Address
                        </span>
                        <span id="edit-address-btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Updating...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Edit Address Modal Styles */
#editAddressModal input:focus,
#editAddressModal select:focus {
    outline: none;
    border-color: #000000 !important;
}

#editAddressModal input::placeholder {
    color: #bdbdbd;
    font-weight: 400;
}

#editAddressModal button:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

#editAddressModal button:active {
    transform: translateY(0);
}

/* Scrollbar styling */
#editAddressModal > div {
    scrollbar-width: thin;
    scrollbar-color: #000000 #e5e5e5;
}

#editAddressModal > div::-webkit-scrollbar {
    width: 8px;
}

#editAddressModal > div::-webkit-scrollbar-track {
    background: #e5e5e5;
}

#editAddressModal > div::-webkit-scrollbar-thumb {
    background: #000000;
    border-radius: 0;
}
</style>

<script>
/**
 * Open Edit Address Modal and load address data
 */
function openEditAddressModal(addressId) {
    console.log('📝 Opening edit address modal for ID:', addressId);
    
    // Show modal
    $('#editAddressModal').css('display', 'flex');
    $('#edit-address-error').hide();
    $('#edit-address-success').hide();
    
    // Load address data
    $.ajax({
        url: `/Axis/api/addresses/${addressId}`,
        type: 'GET',
        success: function(response) {
            console.log('✅ Address data loaded:', response);
            
            if (response.success) {
                // Support both {data: {...}} and plain {AddressID,...}
                const addr = response.data || response;
                $('#edit-address-id').val(addr.AddressID);
                $('#edit-name').val(addr.Name);
                $('#edit-contact').val(addr.ContactNo);
                $('#edit-address1').val(addr.Address1);
                $('#edit-address2').val(addr.Address2 || '');
                $('#edit-address3').val(addr.Address3 || '');
                $('#edit-postcode').val(addr.Postcode);
                $('#edit-state').val(addr.State);
                $('#edit-country').val(addr.Country);
                $('#edit-is-default').prop('checked', parseInt(addr.IsDefault) === 1);
            } else {
                showEditAddressError('Failed to load address data');
            }
        },
        error: function(xhr, status, error) {
            console.error('❌ Error loading address:', error);
            showEditAddressError('Failed to load address. Please try again.');
        }
    });
}

/**
 * Close Edit Address Modal
 */
function closeEditAddressModal() {
    console.log('❌ Closing edit address modal');
    $('#editAddressModal').hide();
    $('#editAddressForm')[0].reset();
}

/**
 * Show error message in edit modal
 */
function showEditAddressError(message) {
    $('#edit-address-error-text').text(message);
    $('#edit-address-error').show();
    setTimeout(() => $('#edit-address-error').fadeOut(), 5000);
}

/**
 * Handle Edit Address Form Submit
 */
$('#editAddressForm').on('submit', function(e) {
    e.preventDefault();
    
    const addressId = $('#edit-address-id').val();
    console.log('💾 Edit address form submitted for ID:', addressId);
    
    // Show loading state
    $('#edit-address-submit-btn').prop('disabled', true);
    $('#edit-address-btn-text').hide();
    $('#edit-address-btn-spinner').show();
    $('#edit-address-error').hide();
    $('#edit-address-success').hide();
    
    // Prepare data
    const formData = {
        Name: $('#edit-name').val().trim(),
        ContactNo: $('#edit-contact').val().trim(),
        Address1: $('#edit-address1').val().trim(),
        Address2: $('#edit-address2').val().trim(),
        Address3: $('#edit-address3').val().trim(),
        Postcode: $('#edit-postcode').val().trim(),
        State: $('#edit-state').val(),
        Country: $('#edit-country').val().trim(),
        IsDefault: $('#edit-is-default').is(':checked') ? 1 : 0
    };
    
    console.log('📤 Sending data:', formData);
    
    // Submit to API
    $.ajax({
        url: `/Axis/api/addresses/${addressId}`,
        type: 'PUT',
        contentType: 'application/json',
        data: JSON.stringify(formData),
        success: function(response) {
            console.log('✅ Update response:', response);
            
            // Reset button state
            $('#edit-address-submit-btn').prop('disabled', false);
            $('#edit-address-btn-text').show();
            $('#edit-address-btn-spinner').hide();
            
            if (response.success) {
                // Show success message
                $('#edit-address-success').show();
                
                // Close modal and reload addresses after 1 second
                setTimeout(() => {
                    closeEditAddressModal();
                    if (typeof loadAddresses === 'function') {
                        loadAddresses();
                    }
                }, 1000);
            } else {
                showEditAddressError(response.message || 'Failed to update address');
            }
        },
        error: function(xhr, status, error) {
            console.error('❌ Update error:', error, xhr.responseText);
            
            // Reset button state
            $('#edit-address-submit-btn').prop('disabled', false);
            $('#edit-address-btn-text').show();
            $('#edit-address-btn-spinner').hide();
            
            // Try to parse error response
            let errorMessage = 'Failed to update address. Please try again.';
            try {
                const errorResponse = JSON.parse(xhr.responseText);
                errorMessage = errorResponse.message || errorMessage;
            } catch (e) {
                console.error('Failed to parse error response:', e);
            }
            
            showEditAddressError(errorMessage);
        }
    });
});

// Close modal when clicking outside
$('#editAddressModal').on('click', function(e) {
    if (e.target === this) {
        closeEditAddressModal();
    }
});
</script>
