<!-- Edit Profile Modal -->
<div id="editProfileModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.8); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: #ffffff; width: 90%; max-width: 600px; border-radius: 0; position: relative; max-height: 90vh; overflow-y: auto;">
        
        <!-- Modal Header -->
        <div style="background: #000000; color: #ffffff; padding: 30px 40px; position: sticky; top: 0; z-index: 1;">
            <h2 style="margin: 0; font-size: 24px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px;">Edit Profile</h2>
            <button onclick="closeEditProfileModal()" style="position: absolute; top: 30px; right: 40px; background: transparent; border: none; color: #ffffff; font-size: 28px; cursor: pointer; padding: 0; line-height: 1; transition: opacity 0.2s;">
                ×
            </button>
        </div>
        
        <!-- Modal Body -->
        <div style="padding: 40px;">
            <form id="editProfileForm">
                
                <!-- Username Field -->
                <div style="margin-bottom: 30px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Username *
                    </label>
                    <input 
                        type="text" 
                        id="edit-username" 
                        name="Username" 
                        required
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box; text-align: left !important;"
                        placeholder="Enter your username"
                    >
                    <small style="display: block; color: #757575; font-size: 12px; margin-top: 6px;">
                        3-20 characters, letters, numbers, and underscores only
                    </small>
                </div>
                
                <!-- Date of Birth Field -->
                <div style="margin-bottom: 30px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Date of Birth
                    </label>
                    <input 
                        type="date" 
                        id="edit-dob" 
                        name="DOB"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box; text-align: left;"
                    >
                    <small style="display: block; color: #757575; font-size: 12px; margin-top: 6px;">
                        Optional - Your date of birth
                    </small>
                </div>
                
                <!-- Email Field -->
                <?php if (!empty($userData['GoogleID'])): ?>
                <div style="margin-bottom: 30px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Email Address
                    </label>
                    <div style="padding: 14px 16px; border: 2px solid #e5e5e5; background: #f5f5f5; font-size: 15px; font-weight: 600; color: #757575;">
                        <?php echo htmlspecialchars($userData['Email'] ?? ''); ?>
                    </div>
                    <small style="display: block; color: #757575; font-size: 12px; margin-top: 6px;">
                        <i class="fab fa-google" style="color: #4285f4;"></i> Google account - to change email, link a different Google account below
                    </small>
                </div>

                <!-- Change Google Account -->
                <div style="margin-bottom: 30px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Change Google Account
                    </label>
                    <button
                        type="button"
                        onclick="window.location.href='/Axis/auth/google/relink'"
                        style="width: 100%; background: #ffffff; color: #000000; border: 2px solid #000000; padding: 14px 20px; border-radius: 0; font-weight: 700; cursor: pointer; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; justify-content: center; gap: 10px;"
                    >
                        <i class="fab fa-google" style="color: #4285f4;"></i>
                        <span>Link Different Google Account</span>
                    </button>
                    <small style="display: block; color: #757575; font-size: 12px; margin-top: 6px;">
                        This will sign you into a different Google account and update your email
                    </small>
                </div>
                <?php else: ?>
                <div style="margin-bottom: 30px;">
                    <label style="display: block; font-size: 11px; color: #757575; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; font-weight: 600;">
                        Email Address *
                    </label>
                    <div style="display: flex; gap: 12px; align-items: flex-start;">
                        <input 
                            type="email" 
                            id="edit-email" 
                            name="Email"
                            required
                            style="flex: 1; padding: 14px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; font-weight: 600; transition: all 0.2s; box-sizing: border-box; text-align: left !important;"
                            placeholder="Enter your email address"
                        >
                        <button 
                            type="button" 
                            id="sendEmailOtpBtn" 
                            onclick="requestEmailVerification()" 
                            style="display: none; background: #000000; color: #ffffff; border: none; padding: 12px 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; white-space: nowrap; border-radius: 0; height: 50px;"
                        >
                            Send Code
                        </button>
                    </div>
                    <div id="email-otp-section" style="margin-top: 12px; display: none;">
                        <div style="display: flex; gap: 12px; align-items: flex-start;">
                            <input 
                                type="text" 
                                id="email-otp-input" 
                                maxlength="6" 
                                placeholder="Enter 6-digit code" 
                                style="flex: 1; padding: 12px 16px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 15px; text-align: center; letter-spacing: 4px; font-weight: 600;"
                            >
                            <button 
                                type="button" 
                                onclick="confirmEmailVerification()" 
                                style="background: #ffffff; color: #000000; border: 2px solid #000000; padding: 12px 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; white-space: nowrap; border-radius: 0;"
                            >
                                Verify
                            </button>
                        </div>
                        <small id="email-otp-status" style="display: block; margin-top: 6px; font-size: 12px; color: #757575;"></small>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Error Message -->
                <div id="modal-error" style="display: none; background: #fff0f0; border-left: 4px solid #ff0000; padding: 14px 16px; margin-bottom: 20px;">
                    <p style="margin: 0; color: #ff0000; font-size: 14px; font-weight: 600;" id="modal-error-message"></p>
                </div>
                
                <!-- Success Message -->
                <div id="modal-success" style="display: none; background: #f0fff4; border-left: 4px solid #00a859; padding: 14px 16px; margin-bottom: 20px;">
                    <p style="margin: 0; color: #00a859; font-size: 14px; font-weight: 600;">Profile updated successfully!</p>
                </div>
                
            </form>
        </div>
        
        <!-- Modal Footer -->
        <div style="background: #f5f5f5; padding: 24px 40px; display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #e5e5e5;">
            <button 
                type="button" 
                onclick="closeEditProfileModal()" 
                style="background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;"
            >
                Cancel
            </button>
            <button 
                type="button" 
                id="saveProfileBtn"
                onclick="saveProfileChanges()" 
                style="background: #000000; color: #ffffff; border: none; padding: 14px 30px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;"
            >
                <span id="save-btn-text">Save Changes</span>
                <i id="save-btn-spinner" class="fas fa-spinner fa-spin" style="display: none;"></i>
            </button>
        </div>
        
    </div>
</div>

<style>
/* Input Text Alignment */
#editProfileModal input[type="text"],
#editProfileModal input[type="email"],
#editProfileModal input[type="date"] {
    text-align: left !important;
}
#edit-username {
    text-align: left !important;
}

/* Ensure placeholders align left as well */
#editProfileModal input[type="text"]::placeholder,
#editProfileModal input[type="email"]::placeholder,
#editProfileModal input[type="date"]::placeholder {
    text-align: left;
}

/* Input Focus States */
#editProfileModal input:focus {
    outline: none;
    border-color: #000000;
}

/* Button Hover States */
#editProfileModal button:hover {
    opacity: 0.85;
}

/* Modal Animation */
@keyframes modalFadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@keyframes modalSlideUp {
    from {
        transform: translateY(30px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

#editProfileModal[style*="display: flex"] {
    animation: modalFadeIn 0.3s ease;
}

#editProfileModal[style*="display: flex"] > div {
    animation: modalSlideUp 0.3s ease;
}
</style>

<script>
const CURRENT_USER_ID = <?php echo (int)($_SESSION['user_id'] ?? 0); ?>;
const IS_GOOGLE_ACCOUNT = <?php echo !empty($userData['GoogleID']) ? 'true' : 'false'; ?>;
let originalEmail = '<?php echo addslashes($userData['Email'] ?? ''); ?>';
let emailChanged = false;
let emailVerified = true;

/**
 * Open Edit Profile Modal
 * Populates form with current user data
 */
function openEditProfileModal() {
    console.log('📝 Opening edit profile modal');
    
    // Show modal
    $('#editProfileModal').css('display', 'flex');
    
    // Hide messages
    $('#modal-error').hide();
    $('#modal-success').hide();
    
    // Populate form with current data from the page
    const currentUsername = ($('#profile-username').text() || '').trim();
    const currentEmail = ($('#profile-email').find('span').text() || '').trim();

    $('#edit-username').val(currentUsername);
    $('#edit-email').val(currentEmail);
    resetEmailVerificationState();
    
    // Get DOB from the page (need to convert back to YYYY-MM-DD format)
    const dobText = $('#profile-dob').text();
    if (dobText && dobText !== 'N/A' && dobText !== 'Invalid Date') {
        // Try to parse the formatted date back to YYYY-MM-DD
        const dobDate = new Date(dobText);
        if (!isNaN(dobDate.getTime())) {
            const year = dobDate.getFullYear();
            const month = String(dobDate.getMonth() + 1).padStart(2, '0');
            const day = String(dobDate.getDate()).padStart(2, '0');
            $('#edit-dob').val(`${year}-${month}-${day}`);
        }
    }
    
    // Prevent body scroll
    $('body').css('overflow', 'hidden');
}

/**
 * Close Edit Profile Modal
 */
function closeEditProfileModal() {
    console.log('❌ Closing edit profile modal');
    
    $('#editProfileModal').css('display', 'none');
    
    // Reset form
    $('#editProfileForm')[0].reset();
    
    // Hide messages
    $('#modal-error').hide();
    $('#modal-success').hide();
    
    // Restore body scroll
    $('body').css('overflow', 'auto');

    resetEmailVerificationState();
}

/**
 * Save Profile Changes
 * Validates and submits form data via AJAX
 */
function saveProfileChanges() {
    console.log('💾 Saving profile changes');

    // Hide previous messages
    $('#modal-error').hide();
    $('#modal-success').hide();

    // Get form data
    const username = ($('#edit-username').val() || '').trim();
    const emailEl = $('#edit-email');
    const email = emailEl.length ? (emailEl.val() || '').trim() : '';
    const dob = $('#edit-dob').val();

    // Validate username
    if (!username) {
        showModalError('Username is required');
        return;
    }

    if (username.length < 3) {
        showModalError('Username must be at least 3 characters');
        return;
    }

    if (!/^[a-zA-Z0-9_ ]+$/.test(username)) {
        showModalError('Username can only contain letters, numbers, spaces, and underscores');
        return;
    }

    // Email validation only for non-Google accounts
    if (!IS_GOOGLE_ACCOUNT) {
        if (!email) {
            showModalError('Email is required');
            return;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showModalError('Please enter a valid email address');
            return;
        }

        if (emailChanged && !emailVerified) {
            showModalError('Please verify your new email address before saving.');
            return;
        }
    }

    // Show loading state
    $('#save-btn-text').hide();
    $('#save-btn-spinner').show();
    $('#saveProfileBtn').prop('disabled', true);

    // Prepare data - only include fields that can be updated
    const updateData = {
        Username: username
    };

    // Add DOB only if provided
    if (dob) {
        updateData.DOB = dob;
    }

    // Add Email only for non-Google accounts (Google users change email via OAuth)
    if (!IS_GOOGLE_ACCOUNT && email) {
        updateData.Email = email;
    }
    
    // Make AJAX call to update profile
    $.ajax({
        url: '/Axis/api/user/profile',
        type: 'PUT',
        contentType: 'application/json',
        data: JSON.stringify({
            UserID: CURRENT_USER_ID,
            ...updateData
        }),
        success: function(response) {
            console.log('✅ Profile updated:', response);
            
            // Reset button state
            $('#save-btn-text').show();
            $('#save-btn-spinner').hide();
            $('#saveProfileBtn').prop('disabled', false);
            
            if (response.success) {
                // Show success message
                $('#modal-success').show();

                // Reload page to show updated data
                setTimeout(function() {
                    window.location.reload();
                }, 1500);
            } else {
                showModalError(response.message || 'Failed to update profile');
            }
        },
        error: function(xhr, status, error) {
            console.error('❌ Update Error:', error);
            console.error('Response:', xhr.responseText);
            
            // Reset button state
            $('#save-btn-text').show();
            $('#save-btn-spinner').hide();
            $('#saveProfileBtn').prop('disabled', false);
            
            let errorMessage = 'Failed to update profile. Please try again.';
            
            try {
                const errorData = JSON.parse(xhr.responseText);
                if (errorData.message) {
                    errorMessage = errorData.message;
                }
            } catch (e) {
                // Use default error message
            }
            
            showModalError(errorMessage);
        }
    });
}

/**
 * Show error message in modal
 */
function showModalError(message) {
    $('#modal-error-message').text(message);
    $('#modal-error').show();
    
    // Scroll to error
    $('#modal-error')[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// Close modal on ESC key
$(document).keyup(function(e) {
    if (e.key === "Escape") {
        closeEditProfileModal();
    }
});

// Close modal on outside click
$('#editProfileModal').click(function(e) {
    if (e.target.id === 'editProfileModal') {
        closeEditProfileModal();
    }
});

function resetEmailVerificationState() {
    // Only for non-Google accounts (Google users change email via OAuth)
    if (!IS_GOOGLE_ACCOUNT) {
        emailChanged = false;
        emailVerified = true;
        $('#sendEmailOtpBtn').hide().prop('disabled', true).text('Send Code');
        $('#email-otp-section').hide();
        $('#email-otp-input').val('');
        $('#email-otp-status').text('');
    }
}

$('#edit-email').on('input', function() {
    if (IS_GOOGLE_ACCOUNT) return;
    const current = $(this).val().trim();
    emailChanged = current.length > 0 && current.toLowerCase() !== originalEmail.toLowerCase();
    emailVerified = !emailChanged;

    if (emailChanged) {
        $('#sendEmailOtpBtn').show().prop('disabled', false).text('Send Code');
    } else {
        resetEmailVerificationState();
    }
});

function requestEmailVerification() {
    if (IS_GOOGLE_ACCOUNT) return;
    if (!emailChanged) return;

    const email = $('#edit-email').val().trim();
    $('#sendEmailOtpBtn').prop('disabled', true).text('Sending...');

    $.ajax({
        url: '/Axis/api/user/profile/email-request',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ email: email }),
        success: function(response) {
            $('#sendEmailOtpBtn').prop('disabled', false);
            if (response.success) {
                $('#sendEmailOtpBtn').text('Resend Code');
                $('#email-otp-section').show();
                $('#email-otp-status').css('color', '#00a859').text(response.message || 'Verification code sent to your new email.');
                $('#modal-error').hide();
            } else {
                $('#sendEmailOtpBtn').text('Send Code');
                showModalError(response.message || 'Failed to send verification code.');
            }
        },
        error: function(xhr) {
            $('#sendEmailOtpBtn').prop('disabled', false).text('Send Code');
            let errorMsg = 'Failed to send verification code. Please try again.';
            try {
                const errorData = JSON.parse(xhr.responseText);
                if (errorData.message) {
                    errorMsg = errorData.message;
                }
            } catch (e) {}
            showModalError(errorMsg);
        }
    });
}

function confirmEmailVerification() {
    if (IS_GOOGLE_ACCOUNT) return;
    const otp = $('#email-otp-input').val().trim();
    if (otp.length !== 6) {
        showModalError('Please enter the 6-digit verification code.');
        return;
    }

    $.ajax({
        url: '/Axis/api/user/profile/email-confirm',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ otp: otp }),
        success: function(response) {
            if (response.success) {
                emailVerified = true;
                $('#email-otp-section').hide();
                $('#email-otp-input').val('');
                $('#sendEmailOtpBtn').hide();
                $('#email-otp-status').text('');
                showModalSuccess('Email verified successfully. Click "Save Changes" to update your profile.');
                
                // Update the original email to the new verified email
                const newEmail = $('#edit-email').val().trim();
                originalEmail = newEmail;
                emailChanged = false;
            } else {
                showModalError(response.message || 'Invalid verification code. Please try again.');
            }
        },
        error: function(xhr) {
            let errorMsg = 'Failed to verify code. Please try again.';
            try {
                const errorData = JSON.parse(xhr.responseText);
                if (errorData.message) {
                    errorMsg = errorData.message;
                }
            } catch (e) {}
            showModalError(errorMsg);
        }
    });
}

function showModalSuccess(message) {
    $('#modal-success').show();
    $('#modal-success p').text(message);
}
</script>
