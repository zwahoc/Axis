<?php include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/header.php'; ?>

<!-- Load Confirm Modal Script -->
<script src="/Axis/assets/js/confirm-modal.js"></script>

<!-- Register Section - Full Width -->
<section style="background: #ffffff; 
                min-height: 100vh; 
                display: flex; 
                align-items: center; 
                padding: 60px 0;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <!-- Logo -->
                <div style="text-align: center; margin-bottom: 40px;">
                    <h1 style="font-size: 42px; 
                               font-weight: 900; 
                               color: #000000; 
                               letter-spacing: -1px; 
                               margin-bottom: 10px;">
                        AXIS
                    </h1>
                    <p style="font-size: 24px; 
                              font-weight: 700; 
                              color: #000000; 
                              margin-bottom: 10px;">
                        CREATE ACCOUNT
                    </p>
                    <p style="font-size: 14px; 
                              color: #757575; 
                              max-width: 400px; 
                              margin: 0 auto; 
                              line-height: 1.6;">
                        Sign up now and get access to exclusive products, deals and benefits.
                    </p>
                </div>

                <!-- Display Session Messages -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div style="background: #fff5f5; 
                               border-left: 4px solid #ff0000; 
                               padding: 16px 20px; 
                               margin-bottom: 20px; 
                               border-radius: 4px;">
                        <div style="display: flex; align-items: start; gap: 12px;">
                            <i class="fas fa-exclamation-circle" style="color: #ff0000; font-size: 18px; margin-top: 2px;"></i>
                            <div style="flex: 1;">
                                <div style="font-weight: 700; color: #ff0000; margin-bottom: 4px; font-size: 14px;">
                                    Error
                                </div>
                                <div style="color: #333333; font-size: 14px; line-height: 1.5;">
                                    <?php echo htmlspecialchars($_SESSION['error']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div style="background: #f0fdf4; 
                               border-left: 4px solid #22c55e; 
                               padding: 16px 20px; 
                               margin-bottom: 20px; 
                               border-radius: 4px;">
                        <div style="display: flex; align-items: start; gap: 12px;">
                            <i class="fas fa-check-circle" style="color: #22c55e; font-size: 18px; margin-top: 2px;"></i>
                            <div style="flex: 1;">
                                <div style="font-weight: 700; color: #22c55e; margin-bottom: 4px; font-size: 14px;">
                                    Success
                                </div>
                                <div style="color: #333333; font-size: 14px; line-height: 1.5;">
                                    <?php echo htmlspecialchars($_SESSION['success']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <!-- Register Form -->
                <form id="registerForm" method="POST" action="/Axis/landing/process_register" style="background: #ffffff; padding: 0;">
                    
                    <!-- Username -->
                    <div style="margin-bottom: 20px;">
                        <input type="text" 
                               name="username" 
                               placeholder="Username" 
                               required
                               minlength="3"
                               maxlength="50"
                               style="width: 100%; 
                                      padding: 16px 20px; 
                                      border: 1px solid #e5e5e5; 
                                      border-radius: 0; 
                                      background: #ffffff; 
                                      color: #000000; 
                                      font-size: 15px; 
                                      outline: none; 
                                      transition: all 0.2s ease; 
                                      font-family: 'Helvetica Neue', Arial, sans-serif;"
                               onfocus="this.style.borderColor='#000000'"
                               onblur="this.style.borderColor='#e5e5e5'">
                    </div>

                    <!-- Email Input with Verification -->
                    <div style="margin-bottom: 20px;">
                        <div id="email-container" style="display: flex; gap: 10px; align-items: center; transition: all 0.3s ease;">
                            <!-- Email Input Field -->
                            <div style="flex: 1;">
                                <input type="email" 
                                       id="email-input"
                                       name="email" 
                                       placeholder="Email address" 
                                       required
                                       style="width: 100%; 
                                              padding: 16px 20px; 
                                              border: 1px solid #e5e5e5; 
                                              border-radius: 0; 
                                              background: #ffffff; 
                                              color: #000000; 
                                              font-size: 15px; 
                                              outline: none; 
                                              transition: all 0.2s ease; 
                                              font-family: 'Helvetica Neue', Arial, sans-serif;"
                                       onfocus="this.style.borderColor='#000000'"
                                       onblur="this.style.borderColor='#e5e5e5'"
                                       oninput="checkEmailForVerification()">
                            </div>
                            
                            <!-- Verify Button (Hidden initially) -->
                            <button type="button" 
                                    id="verify-email-btn"
                                    onclick="sendVerificationCode()"
                                    style="display: none; 
                                           padding: 16px 20px; 
                                           background: #000000; 
                                           color: #ffffff; 
                                           border: none; 
                                           border-radius: 0; 
                                           font-weight: 700; 
                                           font-size: 13px; 
                                           text-transform: uppercase; 
                                           letter-spacing: 1px; 
                                           cursor: pointer; 
                                           white-space: nowrap; 
                                           transition: all 0.2s ease;"
                                    onmouseover="this.style.opacity='0.85'"
                                    onmouseout="this.style.opacity='1'">
                                Verify Email
                            </button>
                            
                            <!-- Verified Badge (Hidden initially) -->
                            <div id="verified-badge" 
                                 style="display: none; 
                                        padding: 16px 20px; 
                                        background: #f0fff4; 
                                        color: #00a859; 
                                        border: 1px solid #00a859; 
                                        border-radius: 0; 
                                        font-weight: 700; 
                                        font-size: 13px; 
                                        text-transform: uppercase; 
                                        letter-spacing: 1px; 
                                        white-space: nowrap;">
                                <i class="fas fa-check-circle"></i> Verified
                            </div>
                        </div>
                        
                        <!-- OTP Input Field (Hidden initially, appears after sending code) -->
                        <div id="otp-input-container" style="display: none; margin-top: 10px;">
                            <input type="text" 
                                   id="email-otp-input"
                                   maxlength="6"
                                   placeholder="Enter 6-digit code" 
                                   style="width: 100%; 
                                          padding: 16px 20px; 
                                          border: 2px solid #ff6b00; 
                                          border-radius: 0; 
                                          background: #fff8f0; 
                                          color: #000000; 
                                          font-size: 15px; 
                                          font-weight: 700; 
                                          text-align: center; 
                                          letter-spacing: 4px; 
                                          outline: none; 
                                          transition: all 0.2s ease; 
                                          font-family: 'Courier New', monospace;"
                                   onfocus="this.style.borderColor='#000000'; this.style.backgroundColor='#ffffff'"
                                   onblur="this.style.borderColor='#ff6b00'; this.style.backgroundColor='#fff8f0'"
                                   oninput="autoVerifyOTP()">
                            <small style="display: block; color: #757575; font-size: 12px; margin-top: 6px; text-align: center;">
                                Check your email for the verification code
                            </small>
                        </div>
                    </div>

                    <!-- Password Input -->
                    <div style="margin-bottom: 20px;">
                        <input type="password" 
                               name="password" 
                               placeholder="Password" 
                               required
                               minlength="8"
                               pattern="(?=.*[A-Za-z]).{8,}"
                               title="Must contain at least 8 characters, include at least one letter, one special character "
                               style="width: 100%; 
                                      padding: 16px 20px; 
                                      border: 1px solid #e5e5e5; 
                                      border-radius: 0; 
                                      background: #ffffff; 
                                      color: #000000; 
                                      font-size: 15px; 
                                      outline: none; 
                                      transition: all 0.2s ease; 
                                      font-family: 'Helvetica Neue', Arial, sans-serif;"
                               onfocus="this.style.borderColor='#000000'"
                               onblur="this.style.borderColor='#e5e5e5'">
                        <p style="font-size: 12px; 
                                  color: #757575; 
                                  margin-top: 8px; 
                                  margin-bottom: 0;">
                            <i class="fas fa-info-circle"></i> Must be at least 8 characters and include letters and a special character
                        </p>
                    </div>

                    <!-- Confirm Password Input -->
                    <div style="margin-bottom: 20px;">
                        <input type="password" 
                               name="confirm_password" 
                               placeholder="Confirm Password" 
                               required
                               minlength="8"
                               style="width: 100%; 
                                      padding: 16px 20px; 
                                      border: 1px solid #e5e5e5; 
                                      border-radius: 0; 
                                      background: #ffffff; 
                                      color: #000000; 
                                      font-size: 15px; 
                                      outline: none; 
                                      transition: all 0.2s ease; 
                                      font-family: 'Helvetica Neue', Arial, sans-serif;"
                               onfocus="this.style.borderColor='#000000'"
                               onblur="this.style.borderColor='#e5e5e5'">
                    </div>

                    <!-- Date of Birth -->
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; 
                                      font-size: 13px; 
                                      font-weight: 700; 
                                      color: #000000; 
                                      margin-bottom: 8px; 
                                      text-transform: uppercase; 
                                      letter-spacing: 0.5px;">
                            Date of Birth
                        </label>
                        <input type="date" 
                               name="dob" 
                               placeholder="Date of Birth" 
                               required
                               max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>"
                               style="width: 100%; 
                                      padding: 16px 20px; 
                                      border: 1px solid #e5e5e5; 
                                      border-radius: 0; 
                                      background: #ffffff; 
                                      color: #000000; 
                                      font-size: 15px; 
                                      outline: none; 
                                      transition: all 0.2s ease; 
                                      font-family: 'Helvetica Neue', Arial, sans-serif;"
                               onfocus="this.style.borderColor='#000000'"
                               onblur="this.style.borderColor='#e5e5e5'">
                        <p style="font-size: 12px; 
                                  color: #757575; 
                                  margin-top: 8px; 
                                  margin-bottom: 0;">
                            <i class="fas fa-gift"></i> Get a reward on your Birthday! (Must be 13+ years old)
                        </p>
                    </div>

                    <!-- Gender Selection -->
                    <div style="margin-bottom: 30px;">
                        <div style="display: grid; 
                                    grid-template-columns: 1fr 1fr; 
                                    gap: 12px;">
                            <label style="display: flex; 
                                          align-items: center; 
                                          padding: 16px 20px; 
                                          border: 1px solid #e5e5e5; 
                                          cursor: pointer; 
                                          transition: all 0.2s ease;"
                                   onmouseover="this.style.borderColor='#000000'"
                                   onmouseout="if(!this.querySelector('input').checked) this.style.borderColor='#e5e5e5'">
                                <input type="radio" 
                                       name="gender" 
                                       value="male" 
                                       required
                                       style="margin-right: 10px; 
                                              cursor: pointer;"
                                       onchange="this.parentElement.style.borderColor='#000000'; this.parentElement.style.backgroundColor='#f5f5f5'">
                                <span style="font-size: 15px; 
                                             color: #000000; 
                                             font-weight: 600;">
                                    Male
                                </span>
                            </label>
                            <label style="display: flex; 
                                          align-items: center; 
                                          padding: 16px 20px; 
                                          border: 1px solid #e5e5e5; 
                                          cursor: pointer; 
                                          transition: all 0.2s ease;"
                                   onmouseover="this.style.borderColor='#000000'"
                                   onmouseout="if(!this.querySelector('input').checked) this.style.borderColor='#e5e5e5'">
                                <input type="radio" 
                                       name="gender" 
                                       value="female" 
                                       required
                                       style="margin-right: 10px; 
                                              cursor: pointer;"
                                       onchange="this.parentElement.style.borderColor='#000000'; this.parentElement.style.backgroundColor='#f5f5f5'">
                                <span style="font-size: 15px; 
                                             color: #000000; 
                                             font-weight: 600;">
                                    Female
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Newsletter Checkbox -->
                    <div style="margin-bottom: 20px;">
                        <label style="display: flex; 
                                      align-items: flex-start; 
                                      cursor: pointer; 
                                      font-size: 13px; 
                                      color: #757575; 
                                      line-height: 1.5;">
                            <input type="checkbox" 
                                   name="newsletter" 
                                   style="margin-right: 10px; 
                                          margin-top: 2px; 
                                          cursor: pointer;">
                            Sign up for emails to get updates from AXIS on products, offers and your Member benefits
                        </label>
                    </div>

                    <!-- Terms & Privacy -->
                    <div style="margin-bottom: 30px; 
                                padding: 20px; 
                                background: #f5f5f5; 
                                font-size: 12px; 
                                color: #757575; 
                                line-height: 1.6;">
                        By creating an account, you agree to AXIS's 
                        <a href="#" style="color: #000000; text-decoration: underline;">Privacy Policy</a> 
                        and 
                        <a href="#" style="color: #000000; text-decoration: underline;">Terms of Use</a>.
                    </div>

                    <!-- Register Button -->
                    <button type="submit" 
                            style="width: 100%; 
                                   background: #000000; 
                                   color: #ffffff; 
                                   border: none; 
                                   padding: 18px; 
                                   border-radius: 0; 
                                   font-weight: 700; 
                                   cursor: pointer; 
                                   transition: all 0.2s ease; 
                                   font-size: 15px; 
                                   text-transform: uppercase; 
                                   letter-spacing: 1px; 
                                   font-family: 'Helvetica Neue', Arial, sans-serif;"
                            onmouseover="this.style.backgroundColor='#111111'"
                            onmouseout="this.style.backgroundColor='#000000'">
                        Create Account
                    </button>

                    <!-- Login Link -->
                    <div style="text-align: center; 
                                margin-top: 30px; 
                                padding-top: 30px; 
                                border-top: 1px solid #e5e5e5;">
                        <p style="color: #757575; 
                                  font-size: 14px; 
                                  margin-bottom: 15px;">
                            Already have an account?
                        </p>
                        <a href="login.php" 
                           style="color: #000000; 
                                  text-decoration: underline; 
                                  font-weight: 700; 
                                  font-size: 15px; 
                                  transition: all 0.2s ease;"
                           onmouseover="this.style.opacity='0.6'"
                           onmouseout="this.style.opacity='1'">
                            Sign In
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
// Email Verification Variables (Global scope)
let emailVerified = false;
let verificationSessionId = null;

// Check if email is valid to show verify button
function checkEmailForVerification() {
    const emailInput = document.getElementById('email-input');
    const verifyBtn = document.getElementById('verify-email-btn');
    const verifiedBadge = document.getElementById('verified-badge');
    const email = emailInput.value.trim();
    
    // Simple email validation regex
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (emailRegex.test(email) && !emailVerified) {
        verifyBtn.style.display = 'block';
        verifiedBadge.style.display = 'none';
    } else if (emailVerified) {
        verifyBtn.style.display = 'none';
        verifiedBadge.style.display = 'block';
    } else {
        verifyBtn.style.display = 'none';
        verifiedBadge.style.display = 'none';
    }
}

// Send verification code to email
function sendVerificationCode() {
    const emailInput = document.getElementById('email-input');
    const verifyBtn = document.getElementById('verify-email-btn');
    const otpContainer = document.getElementById('otp-input-container');
    const email = emailInput.value.trim();
    
    // Disable button and show loading
    verifyBtn.disabled = true;
    verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    
    // Send AJAX request to backend
    $.ajax({
        url: '/Axis/auth/send-verification-otp',
        type: 'POST',
        data: JSON.stringify({ email: email }),
        contentType: 'application/json',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Show OTP input field
                otpContainer.style.display = 'block';
                
                // Show modal
                showEmailVerificationModal();
                
                // Store session ID
                verificationSessionId = response.session_id;
                
                // Hide verify button
                verifyBtn.style.display = 'none';
                
                // Focus OTP input
                setTimeout(() => {
                    document.getElementById('email-otp-input').focus();
                }, 500);
            } else {
                showConfirmModal('Error', response.message || 'Failed to send verification code', null, null, {
                    confirmText: 'OK',
                    cancelText: ''
                });
                verifyBtn.disabled = false;
                verifyBtn.innerHTML = 'Verify Email';
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            let errorMessage = 'Failed to send verification code';
            
            try {
                const response = JSON.parse(xhr.responseText);
                errorMessage = response.message || errorMessage;
                
                // Show remaining attempts if rate limited
                if (response.remaining_attempts !== undefined) {
                    errorMessage += `\n${response.remaining_attempts} attempts remaining.`;
                }
            } catch (e) {
                // Use default error message
            }

            showConfirmModal('Error', errorMessage, null, null, {
                confirmText: 'OK',
                cancelText: ''
            });
            verifyBtn.disabled = false;
            verifyBtn.innerHTML = 'Verify Email';
        }
    });
}

// Auto-verify when 6 digits entered
function autoVerifyOTP() {
    const otpInput = document.getElementById('email-otp-input');
    const otp = otpInput.value.trim();
    
    // Only allow numbers
    otpInput.value = otp.replace(/[^0-9]/g, '');
    
    if (otpInput.value.length === 6) {
        verifyEmailOTP();
    }
}

// Verify the OTP code
function verifyEmailOTP() {
    const emailInput = document.getElementById('email-input');
    const otpInput = document.getElementById('email-otp-input');
    const otpContainer = document.getElementById('otp-input-container');
    const verifiedBadge = document.getElementById('verified-badge');
    const email = emailInput.value.trim();
    const otp = otpInput.value.trim();
    
    if (otp.length !== 6) {
        showConfirmModal(
            'INVALID CODE',
            'Please enter all 6 digits of the verification code.',
            null, null, { confirmText: 'OK', isDanger: true }
        );
        return;
    }
    
    // Disable input
    otpInput.disabled = true;
    
    // Send AJAX request to verify
    $.ajax({
        url: '/Axis/auth/verify-email-otp',
        type: 'POST',
        data: JSON.stringify({ 
            email: email,
            otp: otp 
        }),
        contentType: 'application/json',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Mark as verified
                emailVerified = true;
                
                // Hide OTP container
                otpContainer.style.display = 'none';
                
                // Show verified badge
                verifiedBadge.style.display = 'block';
                
                // Disable email input
                emailInput.disabled = true;
                emailInput.style.background = '#f5f5f5';
                
                // Close modal
                closeEmailVerificationModal();
                
                // Show success modal
                showSuccessModal(
                    'EMAIL VERIFIED',
                    'Your email has been verified successfully! You can now complete your registration.',
                    null
                );
            } else {
                let message = response.message || 'Invalid verification code';
                if (response.remaining_attempts !== undefined && response.remaining_attempts > 0) {
                    message += `\n\n${response.remaining_attempts} attempts remaining.`;
                }
                
                showConfirmModal(
                    'VERIFICATION FAILED',
                    message,
                    null, null, { confirmText: 'OK', isDanger: true }
                );
                
                otpInput.disabled = false;
                otpInput.value = '';
                otpInput.focus();
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            let errorMessage = 'Failed to verify code';
            
            try {
                const response = JSON.parse(xhr.responseText);
                errorMessage = response.message || errorMessage;
                
                // Show remaining attempts if available
                if (response.remaining_attempts !== undefined) {
                    errorMessage += `\n\n${response.remaining_attempts} attempts remaining.`;
                }
            } catch (e) {
                // Use default error message
            }
            
            showConfirmModal(
                'VERIFICATION ERROR',
                errorMessage,
                null, null, { confirmText: 'OK', isDanger: true }
            );
            
            otpInput.disabled = false;
            otpInput.value = '';
            otpInput.focus();
        }
    });
}

// Show email verification modal
function showEmailVerificationModal() {
    const modal = document.getElementById('emailVerificationModal');
    modal.style.display = 'flex';
}

// Close email verification modal
function closeEmailVerificationModal() {
    const modal = document.getElementById('emailVerificationModal');
    modal.style.display = 'none';
}

$(document).ready(function() {
    // Form submission with email verification check
    $('#registerForm').on('submit', function(e) {
        e.preventDefault();
        
        // Check if email is verified
        if (!emailVerified) {
            showConfirmModal(
                'EMAIL NOT VERIFIED',
                'Please verify your email address before registering.',
                function() { document.getElementById('email-input').focus(); },
                null,
                { confirmText: 'OK', isDanger: true }
            );
            return false;
        }
        
        // Get form values
        var password = $('input[name="password"]').val();
        var confirmPassword = $('input[name="confirm_password"]').val();
        
        // Validate passwords match
        if (password !== confirmPassword) {
            showConfirmModal(
                'PASSWORD MISMATCH',
                'The passwords you entered do not match. Please try again.',
                null, null, { confirmText: 'OK', isDanger: true }
            );
            return false;
        }
        
        // Comprehensive password validation (same as change password)
        if (password.length < 8) {
            showConfirmModal(
                'PASSWORD TOO SHORT',
                'Password must be at least 8 characters long.',
                null, null, { confirmText: 'OK', isDanger: true }
            );
            return false;
        }

        if (!/[a-z]/.test(password)) {
            showConfirmModal(
                'INVALID PASSWORD',
                'Password must contain at least one lowercase letter.',
                null, null, { confirmText: 'OK', isDanger: true }
            );
            return false;
        }

        if (!/[A-Z]/.test(password)) {
            showConfirmModal(
                'INVALID PASSWORD',
                'Password must contain at least one uppercase letter.',
                null, null, { confirmText: 'OK', isDanger: true }
            );
            return false;
        }

        if (!/[0-9]/.test(password)) {
            showConfirmModal(
                'INVALID PASSWORD',
                'Password must contain at least one number.',
                null, null, { confirmText: 'OK', isDanger: true }
            );
            return false;
        }

        if (!/[^A-Za-z0-9]/.test(password)) {
            showConfirmModal(
                'INVALID PASSWORD',
                'Password must contain at least one special character.',
                null, null, { confirmText: 'OK', isDanger: true }
            );
            return false;
        }

        // Validate date of birth
        var dob = $('input[name="dob"]').val();
        if (!dob) {
            showConfirmModal(
                'DATE OF BIRTH REQUIRED',
                'Please select your date of birth.',
                null, null, { confirmText: 'OK', isDanger: true }
            );
            return false;
        }
        
        // Prepare data array with only required fields
        var data = {
            username: $('input[name="username"]').val(),
            email: $('input[name="email"]').val(),
            password: password,
            dob: $('input[name="dob"]').val()
        };
        
        // Debug: Log the data being sent
        console.log('Registration Data:', data);
        
        // Submit via AJAX
        $.ajax({
            url: '/Axis/auth/process_register',
            type: 'POST',
            data: JSON.stringify(data),
            contentType: 'application/json',
            dataType: 'json',
            success: function(response) {
                console.log('Success:', response);
                
                if (response.success) {
                    showConfirmModal(
                        'REGISTRATION SUCCESSFUL',
                        response.message || 'Your account has been created successfully!',
                        null, null, {
                            confirmText: 'OK',
                            cancelText: null,
                            isDanger: false,
                            redirectUrl: '/Axis/home'
                        }
                    );
                } else {
                    showConfirmModal(
                        'REGISTRATION FAILED',
                        response.message || 'Unable to create your account. Please try again.',
                        null, null, { confirmText: 'OK', isDanger: true }
                    );
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', error);
                console.error('Response Text:', xhr.responseText);
                console.error('Status:', xhr.status);
                
                // Try to parse error message
                let errorMessage = 'An error occurred during registration';
                try {
                    const response = JSON.parse(xhr.responseText);
                    errorMessage = response.message || errorMessage;
                } catch (e) {
                    // If not JSON, show part of the HTML response for debugging
                    console.error('Raw response:', xhr.responseText.substring(0, 500));
                    errorMessage = 'Server error. Please check your connection and try again.';
                }
                
                showConfirmModal(
                    'SERVER ERROR',
                    errorMessage,
                    null, null, { confirmText: 'OK', isDanger: true }
                );
            }
        });
    });
});

function showSuccessModal(title, message, onConfirm) {
    showConfirmModal(title, message, onConfirm, null, {
        confirmText: 'OK',
        cancelText: null,
        isDanger: false
    });
}
</script>

<!-- Email Verification Modal -->
<div id="emailVerificationModal" 
     style="display: none; 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0, 0, 0, 0.7); 
            z-index: 10000; 
            justify-content: center; 
            align-items: center;">
    <div style="background: #ffffff; 
                padding: 40px; 
                max-width: 500px; 
                width: 90%; 
                border-radius: 0; 
                box-shadow: 0 4px 20px rgba(0,0,0,0.15); 
                position: relative;">
        <!-- Close Button -->
        <button onclick="closeEmailVerificationModal()" 
                style="position: absolute; 
                       top: 15px; 
                       right: 15px; 
                       background: none; 
                       border: none; 
                       font-size: 24px; 
                       cursor: pointer; 
                       color: #000000; 
                       padding: 5px 10px; 
                       line-height: 1;"
                onmouseover="this.style.color='#757575'"
                onmouseout="this.style.color='#000000'">
            &times;
        </button>
        
        <!-- Icon -->
        <div style="text-align: center; margin-bottom: 20px;">
            <i class="fas fa-envelope-open-text" style="font-size: 48px; color: #000000;"></i>
        </div>
        
        <!-- Title -->
        <h2 style="font-size: 24px; 
                   font-weight: 700; 
                   text-align: center; 
                   margin: 0 0 15px 0; 
                   color: #000000; 
                   text-transform: uppercase; 
                   letter-spacing: 1px;">
            Check Your Email
        </h2>
        
        <!-- Message -->
        <p style="text-align: center; 
                  color: #757575; 
                  font-size: 15px; 
                  line-height: 1.6; 
                  margin: 0 0 25px 0;">
            We've sent a 6-digit verification code to your email address. 
            Please enter it in the field below to verify your email.
        </p>
        
        <!-- Instructions -->
        <div style="background: #f5f5f5; 
                    padding: 15px; 
                    border-left: 3px solid #000000; 
                    margin-bottom: 25px;">
            <p style="margin: 0; 
                      font-size: 13px; 
                      color: #000000; 
                      line-height: 1.5;">
                <strong>Note:</strong> The code will expire in 15 minutes. 
                If you don't see the email, check your spam folder.
            </p>
        </div>
        
        <!-- OK Button -->
        <button onclick="closeEmailVerificationModal()" 
                style="width: 100%; 
                       padding: 16px; 
                       background: #000000; 
                       color: #ffffff; 
                       border: none; 
                       border-radius: 0; 
                       font-size: 14px; 
                       font-weight: 700; 
                       text-transform: uppercase; 
                       letter-spacing: 1px; 
                       cursor: pointer; 
                       transition: all 0.2s ease;"
                onmouseover="this.style.opacity='0.85'"
                onmouseout="this.style.opacity='1'">
            Got It
        </button>
    </div>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/footer.php'; ?>
