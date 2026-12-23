<?php
/**
 * Change Password View
 * Pure view - receives $email from controller
 * All logic (session checks, redirects) handled in AuthController::changePassword()
 */
include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/header.php';
?>

<!-- Change Password Section -->
<section style="background: #ffffff;
                min-height: 100vh;
                display: flex;
                align-items: center;
                padding: 60px 0;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <!-- Header -->
                <div style="text-align: center; margin-bottom: 40px;">
                    <div style="width: 80px;
                                height: 80px;
                                background: #00a859;
                                border-radius: 50%;
                                margin: 0 auto 20px;
                                display: flex;
                                align-items: center;
                                justify-content: center;">
                        <i class="fas fa-key" style="font-size: 40px; color: #ffffff;"></i>
                    </div>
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
                              margin-bottom: 15px;">
                        RESET PASSWORD
                    </p>
                    <p style="font-size: 14px;
                              color: #757575;
                              line-height: 1.6;">
                        Enter your new password for<br>
                        <strong><?php echo htmlspecialchars($email); ?></strong>
                    </p>
                </div>

                <!-- Change Password Form -->
                <form id="changePasswordForm" style="background: #ffffff; padding: 0;">

                    <!-- Error Message -->
                    <div id="error-message" style="display: none;
                                    padding: 16px 20px;
                                    margin-bottom: 24px;
                                    border-radius: 0;
                                    background: #fff0f0;
                                    color: #ff0000;
                                    border-left: 4px solid #ff0000;
                                    font-size: 14px;
                                    font-weight: 600;">
                    </div>

                    <!-- New Password -->
                    <div style="margin-bottom: 20px;">
                        <label style="display: block;
                                      font-size: 13px;
                                      color: #757575;
                                      margin-bottom: 10px;
                                      text-transform: uppercase;
                                      letter-spacing: 1px;
                                      font-weight: 700;">
                            New Password
                        </label>
                        <div style="position: relative;">
                            <input type="password"
                                   id="new-password"
                                   name="new_password"
                                   required
                                   style="width: 100%;
                                          padding: 16px 50px 16px 20px;
                                          border: 1px solid #e5e5e5;
                                          border-radius: 0;
                                          background: #ffffff;
                                          color: #000000;
                                          font-size: 15px;
                                          outline: none;
                                          transition: all 0.2s ease;
                                          font-family: 'Helvetica Neue', Arial, sans-serif;
                                          box-sizing: border-box;"
                                   onfocus="this.style.borderColor='#000000'"
                                   onblur="this.style.borderColor='#e5e5e5'">
                            <button type="button"
                                    onclick="togglePasswordVisibility('new-password')"
                                    style="position: absolute;
                                           right: 20px;
                                           top: 50%;
                                           transform: translateY(-50%);
                                           background: none;
                                           border: none;
                                           color: #757575;
                                           cursor: pointer;
                                           padding: 0;
                                           font-size: 16px;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="password-strength" style="margin-top: 8px; font-size: 12px;"></div>
                    </div>

                    <!-- Confirm Password -->
                    <div style="margin-bottom: 30px;">
                        <label style="display: block;
                                      font-size: 13px;
                                      color: #757575;
                                      margin-bottom: 10px;
                                      text-transform: uppercase;
                                      letter-spacing: 1px;
                                      font-weight: 700;">
                            Confirm Password
                        </label>
                        <div style="position: relative;">
                            <input type="password"
                                   id="confirm-password"
                                   name="confirm_password"
                                   required
                                   style="width: 100%;
                                          padding: 16px 50px 16px 20px;
                                          border: 1px solid #e5e5e5;
                                          border-radius: 0;
                                          background: #ffffff;
                                          color: #000000;
                                          font-size: 15px;
                                          outline: none;
                                          transition: all 0.2s ease;
                                          font-family: 'Helvetica Neue', Arial, sans-serif;
                                          box-sizing: border-box;"
                                   onfocus="this.style.borderColor='#000000'"
                                   onblur="this.style.borderColor='#e5e5e5'">
                            <button type="button"
                                    onclick="togglePasswordVisibility('confirm-password')"
                                    style="position: absolute;
                                           right: 20px;
                                           top: 50%;
                                           transform: translateY(-50%);
                                           background: none;
                                           border: none;
                                           color: #757575;
                                           cursor: pointer;
                                           padding: 0;
                                           font-size: 16px;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="password-match" style="margin-top: 8px; font-size: 12px;"></div>
                    </div>

                    <!-- Password Requirements -->
                    <div style="background: #f5f5f5;
                                padding: 20px;
                                margin-bottom: 30px;
                                border-left: 4px solid #000000;">
                        <p style="font-size: 12px;
                                  color: #000000;
                                  margin-bottom: 10px;
                                  font-weight: 700;
                                  text-transform: uppercase;
                                  letter-spacing: 0.5px;">
                            Password Requirements:
                        </p>
                        <ul style="font-size: 12px;
                                   color: #757575;
                                   margin: 0;
                                   padding-left: 20px;
                                   line-height: 1.8;">
                            <li>At least 8 characters long</li>
                            <li>Contains uppercase and lowercase letters</li>
                            <li>Contains at least one number</li>
                            <li>Contains at least one special character</li>
                        </ul>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit"
                            id="submitBtn"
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
                        <span id="btn-text">Reset Password</span>
                        <i id="btn-spinner" class="fas fa-spinner fa-spin" style="display: none;"></i>
                    </button>
                </form>

                <!-- Back to Login -->
                <div style="text-align: center;
                            margin-top: 30px;
                            padding-top: 30px;
                            border-top: 1px solid #e5e5e5;">
                    <a href="/Axis/auth/login"
                       style="color: #000000;
                              text-decoration: underline;
                              font-weight: 700;
                              font-size: 15px;
                              transition: all 0.2s ease;"
                       onmouseover="this.style.opacity='0.6'"
                       onmouseout="this.style.opacity='1'">
                        ← Back to Sign In
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Toggle password visibility
function togglePasswordVisibility(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = event.currentTarget.querySelector('i');

    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Password strength indicator
$(document).ready(function() {
    const newPasswordField = $('#new-password');
    const confirmPasswordField = $('#confirm-password');
    const strengthDiv = $('#password-strength');
    const matchDiv = $('#password-match');

    newPasswordField.on('input', function() {
        const password = $(this).val();
        let missing = [];

        // Check all requirements
        if (password.length < 8) missing.push('At least 8 characters');
        if (!/[a-z]/.test(password)) missing.push('Lowercase letter');
        if (!/[A-Z]/.test(password)) missing.push('Uppercase letter');
        if (!/[0-9]/.test(password)) missing.push('Number');
        if (!/[^A-Za-z0-9]/.test(password)) missing.push('Special character');

        if (password.length === 0) {
            strengthDiv.html('');
        } else if (missing.length > 0) {
            strengthDiv.html('<span style="color: #ff0000;">✗ Missing: ' + missing.join(', ') + '</span>');
        } else {
            strengthDiv.html('<span style="color: #00a859;">✓ All requirements met</span>');
        }

        // Check match if confirm field has value
        if (confirmPasswordField.val()) {
            checkPasswordMatch();
        }
    });

    confirmPasswordField.on('input', checkPasswordMatch);

    function checkPasswordMatch() {
        const password = newPasswordField.val();
        const confirm = confirmPasswordField.val();

        if (confirm.length === 0) {
            matchDiv.html('');
        } else if (password === confirm) {
            matchDiv.html('<span style="color: #00a859;">✓ Passwords match</span>');
        } else {
            matchDiv.html('<span style="color: #ff0000;">✗ Passwords do not match</span>');
        }
    }

    // Handle form submission
    $('#changePasswordForm').on('submit', function(e) {
        e.preventDefault();

        const newPassword = $('#new-password').val();
        const confirmPassword = $('#confirm-password').val();

        // Hide error message
        $('#error-message').hide();

        // Validation
        if (newPassword !== confirmPassword) {
            $('#error-message').text('Passwords do not match').show();
            return;
        }

        // Comprehensive password validation
        if (newPassword.length < 8) {
            $('#error-message').text('Password must be at least 8 characters long').show();
            return;
        }

        if (!/[a-z]/.test(newPassword)) {
            $('#error-message').text('Password must contain at least one lowercase letter').show();
            return;
        }

        if (!/[A-Z]/.test(newPassword)) {
            $('#error-message').text('Password must contain at least one uppercase letter').show();
            return;
        }

        if (!/[0-9]/.test(newPassword)) {
            $('#error-message').text('Password must contain at least one number').show();
            return;
        }

        if (!/[^A-Za-z0-9]/.test(newPassword)) {
            $('#error-message').text('Password must contain at least one special character').show();
            return;
        }

        // Show loading state
        $('#btn-text').hide();
        $('#btn-spinner').show();
        $('#submitBtn').prop('disabled', true);

        // Submit via AJAX
        $.ajax({
            url: '/Axis/auth/reset-password',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                new_password: newPassword,
                confirm_password: confirmPassword
            }),
            success: function(response) {
                console.log('✅ Response:', response);

                // Reset button state
                $('#btn-text').show();
                $('#btn-spinner').hide();
                $('#submitBtn').prop('disabled', false);

                if (response.success) {
                    // Show success message and redirect
                    window.location.href = '/Axis/auth/login?reset=success';
                } else {
                    $('#error-message').text(response.message || 'Failed to reset password').show();
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Error:', error);
                console.error('Response:', xhr.responseText);

                // Reset button state
                $('#btn-text').show();
                $('#btn-spinner').hide();
                $('#submitBtn').prop('disabled', false);

                let errorMessage = 'An error occurred. Please try again.';

                try {
                    const errorData = JSON.parse(xhr.responseText);
                    if (errorData.message) {
                        errorMessage = errorData.message;
                    }
                } catch (e) {
                    // Use default error message
                }

                $('#error-message').text(errorMessage).show();
            }
        });
    });
});
</script>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/footer.php'; ?>
