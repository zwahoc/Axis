<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/Axis/config/config.php';
include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/header.php';
?>

<!-- Forgot Password Section -->
<section style="background: #ffffff;
                min-height: 100vh;
                display: flex;
                align-items: center;
                padding: 60px 0;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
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
                              margin-bottom: 15px;">
                        PASSWORD RECOVERY
                    </p>
                    <p style="font-size: 14px;
                              color: #757575;
                              line-height: 1.6;">
                        Enter your email address and we'll send you a verification code to reveal your password.
                    </p>
                </div>

                <!-- Forgot Password Form -->
                <form id="forgotPasswordForm" style="background: #ffffff; padding: 0;">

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

                    <!-- Success Message -->
                    <div id="success-message" style="display: none;
                                    padding: 16px 20px;
                                    margin-bottom: 24px;
                                    border-radius: 0;
                                    background: #f0fff4;
                                    color: #00a859;
                                    border-left: 4px solid #00a859;
                                    font-size: 14px;
                                    font-weight: 600;">
                        Verification code sent! Redirecting...
                    </div>

                    <!-- Email Input -->
                    <div style="margin-bottom: 30px;">
                        <input type="email"
                               id="email"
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
                                      font-family: 'Helvetica Neue', Arial, sans-serif;
                                      box-sizing: border-box;"
                               onfocus="this.style.borderColor='#000000'"
                               onblur="this.style.borderColor='#e5e5e5'">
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
                        <span id="btn-text">Send Email</span>
                        <i id="btn-spinner" class="fas fa-spinner fa-spin" style="display: none;"></i>
                    </button>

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
                </form>

                <!-- Help Text -->
                <div style="margin-top: 40px;
                            padding: 20px;
                            background: #f5f5f5;
                            text-align: center;">
                    <p style="font-size: 13px;
                              color: #757575;
                              margin-bottom: 10px;">
                        Need help?
                    </p>
                    <a href="#"
                       style="color: #000000;
                              font-weight: 700;
                              text-decoration: underline;
                              font-size: 14px;">
                        Contact Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
$(document).ready(function() {
    $('#forgotPasswordForm').on('submit', function(e) {
        e.preventDefault();

        // Hide messages
        $('#error-message').hide();
        $('#success-message').hide();

        // Get email
        const email = $('#email').val().trim();

        // Basic validation
        if (!email) {
            $('#error-message').text('Please enter your email address').show();
            return;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            $('#error-message').text('Please enter a valid email address').show();
            return;
        }

        // Show loading state
        $('#btn-text').hide();
        $('#btn-spinner').show();
        $('#submitBtn').prop('disabled', true);

        // Submit via AJAX
        $.ajax({
            url: '/Axis/auth/forgot-password',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ email: email }),
            success: function(response) {
                console.log('✅ Response:', response);

                // Reset button state
                $('#btn-text').show();
                $('#btn-spinner').hide();
                $('#submitBtn').prop('disabled', false);

                if (response.success) {
                    // Show success message
                    $('#success-message').show();

                    // Redirect to OTP verification page
                    setTimeout(function() {
                        window.location.href = '/Axis/pages/auth/verify_otp.php';
                    }, 1500);
                } else {
                    $('#error-message').text(response.message || 'Failed to send verification code').show();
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
