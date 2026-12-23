<!-- Delete Account Modal -->
<div id="deleteAccountModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 9999; opacity: 0; transition: opacity 0.3s ease;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) scale(0.9); background: #ffffff; width: 90%; max-width: 500px; border-radius: 0; box-shadow: 0 10px 40px rgba(0,0,0,0.3); transition: all 0.3s ease;">
        <!-- Modal Header -->
        <div style="padding: 30px; border-bottom: 1px solid #e5e5e5; background: #fff5f5;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h2 style="font-size: 20px; font-weight: 700; color: #ff0000; margin: 0; text-transform: uppercase; letter-spacing: 1px;">
                    <i class="fas fa-exclamation-triangle"></i> Delete Account
                </h2>
                <button onclick="closeDeleteAccountModal()" style="background: none; border: none; font-size: 24px; color: #757575; cursor: pointer; padding: 0; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; transition: color 0.2s;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Step 1: Pending Orders Check (initially hidden, shows after confirmation) -->
        <div id="delete-step-1" style="display: none; padding: 30px;">
            <div style="text-align: center; padding: 40px 20px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #757575; margin-bottom: 20px;"></i>
                <h3 style="font-size: 18px; font-weight: 700; color: #000000; margin-bottom: 10px;">
                    Checking Account Status...
                </h3>
                <p style="font-size: 14px; color: #757575;">
                    Please wait while we verify your account can be deleted.
                </p>
            </div>
        </div>

        <!-- Step 2: OTP Verification -->
        <div id="delete-step-2" style="display: none; padding: 30px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 80px; height: 80px; border-radius: 50%; background: #fff5f5; margin-bottom: 20px;">
                    <i class="fas fa-envelope" style="font-size: 36px; color: #ff0000;"></i>
                </div>
                <h3 style="font-size: 18px; font-weight: 700; color: #000000; margin-bottom: 10px;">
                    Verify Your Email
                </h3>
                <p style="font-size: 14px; color: #757575; line-height: 1.6;">
                    We've sent a verification code to<br>
                    <strong id="delete-user-email">your email</strong>
                </p>
                <p id="delete-otp-timer" style="font-size: 13px; color: #ff6b6b; font-weight: 600; margin-top: 10px;">
                    Code expires in 5:00
                </p>
            </div>

            <form id="deleteAccountStep2Form">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #000000; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; text-align: center;">
                        Enter 6-Digit Code
                    </label>
                    <input type="text" id="delete-otp" name="otp" required maxlength="6" pattern="[0-9]{6}"
                           style="width: 100%; padding: 14px; border: 2px solid #e5e5e5; border-radius: 0; font-size: 24px; text-align: center; letter-spacing: 10px; transition: all 0.2s; box-sizing: border-box; font-weight: 700;">
                    <div style="text-align: center; margin-top: 12px;">
                        <button type="button" id="resendDeleteOtpBtn" onclick="resendDeleteOTP()" 
                                style="background: none; border: none; color: #000000; font-size: 12px; text-decoration: underline; cursor: pointer; font-weight: 600;">
                            Resend Code
                        </button>
                        <span id="resend-cooldown" style="display: none; font-size: 12px; color: #757575; font-weight: 600;">
                            Resend available in <span id="resend-seconds">60</span>s
                        </span>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; margin-top: 30px;">
                    <button type="button" onclick="closeDeleteAccountModal()" 
                            style="flex: 1; background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 14px 20px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                        Cancel
                    </button>
                    <button type="submit" id="deleteStep2Btn"
                            style="flex: 1; background: #ff0000; color: #ffffff; border: none; padding: 14px 20px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                        Delete Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Timer variables
let otpExpiryTimer = null;
let resendCooldownTimer = null;
let otpExpiryTime = null;

// Open modal with confirmation first
function openDeleteAccountModal() {
    // Show custom confirm modal first
    showConfirmModal(
        'Delete Account',
        'Are you sure you want to delete your account? This action is irreversible.',
        function() {
            // User confirmed - now show the modal and check for orders
            proceedWithDeletion();
        },
        null,
        { 
            confirmText: 'Yes, Delete My Account', 
            cancelText: 'Cancel',
            isDanger: true
        }
    );
}

// Proceed with deletion after confirmation
function proceedWithDeletion() {
    const modal = document.getElementById('deleteAccountModal');
    modal.style.display = 'block';
    setTimeout(() => {
        modal.style.opacity = '1';
        modal.querySelector('div > div').style.transform = 'translate(-50%, -50%) scale(1)';
    }, 10);
    
    // Show step 1 (checking screen)
    document.getElementById('delete-step-1').style.display = 'block';
    document.getElementById('delete-step-2').style.display = 'none';
    
    // Immediately check orders and send OTP
    checkOrdersAndSendOTP();
}

// Check orders and send OTP
function checkOrdersAndSendOTP() {
    $.ajax({
        url: '/Axis/api/user/account/delete-request',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({}),
        success: function(response) {
            if (response.success) {
                // Show user's email
                document.getElementById('delete-user-email').textContent = response.data.email;
                
                // Move to step 2 (OTP input)
                document.getElementById('delete-step-1').style.display = 'none';
                document.getElementById('delete-step-2').style.display = 'block';
                
                // Start OTP expiry timer (5 minutes = 300 seconds)
                startOTPExpiryTimer(300);
                
                // Start resend cooldown (60 seconds)
                startResendCooldown(60);
                
                showNotification(response.message || 'Verification code sent to your email', 'success');
            } else {
                // Error (likely pending orders) - close modal and show error
                closeDeleteAccountModal();
                showNotification(response.message || 'Failed to process request', 'error');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            closeDeleteAccountModal();
            
            // Check if it's a rate limit error
            if (xhr.status === 429) {
                showNotification(response?.message || 'Please wait before requesting again', 'error');
            } else {
                showNotification(response?.message || 'Failed to process request', 'error');
            }
        }
    });
}

// Start OTP expiry countdown timer (5 minutes)
function startOTPExpiryTimer(seconds) {
    // Clear existing timer
    if (otpExpiryTimer) {
        clearInterval(otpExpiryTimer);
    }
    
    otpExpiryTime = Date.now() + (seconds * 1000);
    const timerElement = document.getElementById('delete-otp-timer');
    
    function updateTimer() {
        const remaining = Math.max(0, Math.floor((otpExpiryTime - Date.now()) / 1000));
        
        if (remaining <= 0) {
            clearInterval(otpExpiryTimer);
            timerElement.textContent = 'Code expired';
            timerElement.style.color = '#dc3545';
            
            // Disable submit button
            const submitBtn = document.getElementById('deleteStep2Btn');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Code Expired';
            
            // Show notification
            showNotification('Verification code has expired. Please request a new one.', 'error');
            return;
        }
        
        const minutes = Math.floor(remaining / 60);
        const secs = remaining % 60;
        timerElement.textContent = `Code expires in ${minutes}:${secs.toString().padStart(2, '0')}`;
        
        // Change color when less than 1 minute remaining
        if (remaining <= 60) {
            timerElement.style.color = '#dc3545';
        } else {
            timerElement.style.color = '#ff6b6b';
        }
    }
    
    updateTimer();
    otpExpiryTimer = setInterval(updateTimer, 1000);
}

// Start resend cooldown timer (60 seconds)
function startResendCooldown(seconds) {
    // Clear existing timer
    if (resendCooldownTimer) {
        clearInterval(resendCooldownTimer);
    }
    
    const resendBtn = document.getElementById('resendDeleteOtpBtn');
    const cooldownSpan = document.getElementById('resend-cooldown');
    const secondsSpan = document.getElementById('resend-seconds');
    
    let remaining = seconds;
    
    // Disable button and show cooldown
    resendBtn.style.display = 'none';
    cooldownSpan.style.display = 'inline';
    
    function updateCooldown() {
        remaining--;
        secondsSpan.textContent = remaining;
        
        if (remaining <= 0) {
            clearInterval(resendCooldownTimer);
            resendBtn.style.display = 'inline';
            cooldownSpan.style.display = 'none';
        }
    }
    
    secondsSpan.textContent = remaining;
    resendCooldownTimer = setInterval(updateCooldown, 1000);
}

// Close modal
function closeDeleteAccountModal() {
    // Clear timers
    if (otpExpiryTimer) {
        clearInterval(otpExpiryTimer);
        otpExpiryTimer = null;
    }
    if (resendCooldownTimer) {
        clearInterval(resendCooldownTimer);
        resendCooldownTimer = null;
    }
    
    const modal = document.getElementById('deleteAccountModal');
    modal.style.opacity = '0';
    modal.querySelector('div > div').style.transform = 'translate(-50%, -50%) scale(0.9)';
    setTimeout(() => {
        modal.style.display = 'none';
        // Reset form
        document.getElementById('deleteAccountStep2Form').reset();
        
        // Reset submit button
        const submitBtn = document.getElementById('deleteStep2Btn');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Delete Account';
    }, 300);
}

// Back to step 1 (not used in new flow, but kept for compatibility)
function backToStep1() {
    closeDeleteAccountModal();
}

// Step 2: Verify OTP and delete account
document.getElementById('deleteAccountStep2Form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const otp = document.getElementById('delete-otp').value;
    const submitBtn = document.getElementById('deleteStep2Btn');
    
    if (otp.length !== 6) {
        showNotification('Please enter a 6-digit code', 'error');
        return;
    }
    
    // Disable button
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
    
    // Send request
    $.ajax({
        url: '/Axis/api/user/account/delete-confirm',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ otp: otp }),
        success: function(response) {
            if (response.success) {
                showNotification('Account deleted successfully. Redirecting...', 'success');
                
                // Redirect to logout after 2 seconds
                setTimeout(function() {
                    window.location.href = '/Axis/auth/logout';
                }, 2000);
            } else {
                showNotification(response.message || 'Failed to delete account', 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Delete Account';
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            showNotification(response?.message || 'Failed to delete account', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Delete Account';
        }
    });
});

// Resend OTP
function resendDeleteOTP() {
    const btn = document.getElementById('resendDeleteOtpBtn');
    const cooldownSpan = document.getElementById('resend-cooldown');
    
    btn.disabled = true;
    btn.textContent = 'Sending...';
    
    $.ajax({
        url: '/Axis/api/user/account/delete-resend-otp',
        method: 'POST',
        success: function(response) {
            if (response.success) {
                showNotification('New code sent to your email', 'success');
                
                // Restart OTP expiry timer (5 minutes)
                startOTPExpiryTimer(300);
                
                // Restart resend cooldown (60 seconds)
                startResendCooldown(60);
                
                // Re-enable submit button if it was disabled
                const submitBtn = document.getElementById('deleteStep2Btn');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Delete Account';
            } else {
                showNotification(response.message || 'Failed to resend code', 'error');
                btn.disabled = false;
                btn.textContent = 'Resend Code';
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            
            // Check if it's a rate limit error
            if (xhr.status === 429) {
                showNotification(response?.message || 'Please wait before resending', 'error');
            } else {
                showNotification(response?.message || 'Failed to resend code', 'error');
            }
            
            btn.disabled = false;
            btn.textContent = 'Resend Code';
        }
    });
}
</script>
