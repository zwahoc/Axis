<?php 
require_once $_SERVER['DOCUMENT_ROOT'] . '/Axis/config/config.php';

// Check if email is set in session
if (!isset($_SESSION['reset_email'])) {
    header('Location: /Axis/pages/auth/forgot_password.php');
    exit();
}

$email = $_SESSION['reset_email'];

include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/header.php'; 
?>

<!-- OTP Verification Section -->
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
                        VERIFY CODE
                    </p>
                    <p style="font-size: 14px; 
                              color: #757575; 
                              line-height: 1.6; 
                              margin-bottom: 5px;">
                        We've sent a verification code to
                    </p>
                    <p style="font-size: 15px; 
                              color: #000000; 
                              font-weight: 700;">
                        <?php echo htmlspecialchars($email); ?>
                    </p>
                </div>

                <!-- OTP Form -->
                <form id="otpForm" style="background: #ffffff; padding: 0;">
                    
                    <!-- Error Message -->
                    <div id="error-message" style="display: none; 
                                    padding: 16px 20px; 
                                    margin-bottom: 24px; 
                                    border-radius: 0; 
                                    background: #fff0f0; 
                                    color: #ff0000; 
                                    border-left: 4px solid #ff0000; 
                                    text-align: center; 
                                    font-size: 14px; 
                                    font-weight: 600;">
                    </div>
                    
                    <!-- Warning Message for Remaining Attempts -->
                    <div id="warning-message" style="display: none; 
                                    padding: 16px 20px; 
                                    margin-bottom: 24px; 
                                    border-radius: 0; 
                                    background: #fff8e1; 
                                    color: #f57c00; 
                                    border-left: 4px solid #f57c00; 
                                    text-align: center; 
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
                                    text-align: center; 
                                    font-size: 14px; 
                                    font-weight: 600;">
                        Verification successful! Redirecting...
                    </div>
                    
                    <!-- OTP Input Container -->
                    <div style="margin-bottom: 30px;">
                        <div style="display: flex; 
                                    gap: 12px; 
                                    justify-content: center; 
                                    margin-bottom: 20px;">
                            <!-- OTP Digit 1 -->
                            <input type="text" 
                                   name="otp1" 
                                   maxlength="1" 
                                   required
                                   pattern="[0-9]"
                                   style="width: 60px; 
                                          height: 60px; 
                                          text-align: center; 
                                          font-size: 24px; 
                                          font-weight: 700; 
                                          border: 2px solid #e5e5e5; 
                                          border-radius: 0; 
                                          background: #ffffff; 
                                          color: #000000; 
                                          outline: none; 
                                          transition: all 0.2s ease; 
                                          font-family: 'Courier New', monospace;"
                                   onfocus="this.style.borderColor='#000000'; this.style.backgroundColor='#f5f5f5'"
                                   onblur="this.style.borderColor='#e5e5e5'; this.style.backgroundColor='#ffffff'"
                                   oninput="if(this.value.length===1) document.getElementsByName('otp2')[0].focus()">
                            <!-- OTP Digit 2 -->
                            <input type="text" 
                                   name="otp2" 
                                   maxlength="1" 
                                   required
                                   pattern="[0-9]"
                                   style="width: 60px; 
                                          height: 60px; 
                                          text-align: center; 
                                          font-size: 24px; 
                                          font-weight: 700; 
                                          border: 2px solid #e5e5e5; 
                                          border-radius: 0; 
                                          background: #ffffff; 
                                          color: #000000; 
                                          outline: none; 
                                          transition: all 0.2s ease; 
                                          font-family: 'Courier New', monospace;"
                                   onfocus="this.style.borderColor='#000000'; this.style.backgroundColor='#f5f5f5'"
                                   onblur="this.style.borderColor='#e5e5e5'; this.style.backgroundColor='#ffffff'"
                                   oninput="if(this.value.length===1) document.getElementsByName('otp3')[0].focus()">
                            <!-- OTP Digit 3 -->
                            <input type="text" 
                                   name="otp3" 
                                   maxlength="1" 
                                   required
                                   pattern="[0-9]"
                                   style="width: 60px; 
                                          height: 60px; 
                                          text-align: center; 
                                          font-size: 24px; 
                                          font-weight: 700; 
                                          border: 2px solid #e5e5e5; 
                                          border-radius: 0; 
                                          background: #ffffff; 
                                          color: #000000; 
                                          outline: none; 
                                          transition: all 0.2s ease; 
                                          font-family: 'Courier New', monospace;"
                                   onfocus="this.style.borderColor='#000000'; this.style.backgroundColor='#f5f5f5'"
                                   onblur="this.style.borderColor='#e5e5e5'; this.style.backgroundColor='#ffffff'"
                                   oninput="if(this.value.length===1) document.getElementsByName('otp4')[0].focus()">
                            <!-- OTP Digit 4 -->
                            <input type="text" 
                                   name="otp4" 
                                   maxlength="1" 
                                   required
                                   pattern="[0-9]"
                                   style="width: 60px; 
                                          height: 60px; 
                                          text-align: center; 
                                          font-size: 24px; 
                                          font-weight: 700; 
                                          border: 2px solid #e5e5e5; 
                                          border-radius: 0; 
                                          background: #ffffff; 
                                          color: #000000; 
                                          outline: none; 
                                          transition: all 0.2s ease; 
                                          font-family: 'Courier New', monospace;"
                                   onfocus="this.style.borderColor='#000000'; this.style.backgroundColor='#f5f5f5'"
                                   onblur="this.style.borderColor='#e5e5e5'; this.style.backgroundColor='#ffffff'"
                                   oninput="if(this.value.length===1) document.getElementsByName('otp5')[0].focus()">
                            <!-- OTP Digit 5 -->
                            <input type="text" 
                                   name="otp5" 
                                   maxlength="1" 
                                   required
                                   pattern="[0-9]"
                                   style="width: 60px; 
                                          height: 60px; 
                                          text-align: center; 
                                          font-size: 24px; 
                                          font-weight: 700; 
                                          border: 2px solid #e5e5e5; 
                                          border-radius: 0; 
                                          background: #ffffff; 
                                          color: #000000; 
                                          outline: none; 
                                          transition: all 0.2s ease; 
                                          font-family: 'Courier New', monospace;"
                                   onfocus="this.style.borderColor='#000000'; this.style.backgroundColor='#f5f5f5'"
                                   onblur="this.style.borderColor='#e5e5e5'; this.style.backgroundColor='#ffffff'"
                                   oninput="if(this.value.length===1) document.getElementsByName('otp6')[0].focus()">
                            <!-- OTP Digit 6 -->
                            <input type="text" 
                                   name="otp6" 
                                   maxlength="1" 
                                   required
                                   pattern="[0-9]"
                                   style="width: 60px; 
                                          height: 60px; 
                                          text-align: center; 
                                          font-size: 24px; 
                                          font-weight: 700; 
                                          border: 2px solid #e5e5e5; 
                                          border-radius: 0; 
                                          background: #ffffff; 
                                          color: #000000; 
                                          outline: none; 
                                          transition: all 0.2s ease; 
                                          font-family: 'Courier New', monospace;"
                                   onfocus="this.style.borderColor='#000000'; this.style.backgroundColor='#f5f5f5'"
                                   onblur="this.style.borderColor='#e5e5e5'; this.style.backgroundColor='#ffffff'">
                        </div>

                        <!-- Timer -->
                        <div style="text-align: center; margin-top: 20px;">
                            <p style="font-size: 14px; 
                                      color: #757575; 
                                      margin-bottom: 10px;">
                                Code expires in <span style="color: #ff6b00; 
                                                             font-weight: 700;" 
                                                      id="timer">15:00</span>
                            </p>
                        </div>
                    </div>

                    <!-- Verify Button -->
                    <button type="submit" 
                            id="verifyBtn"
                            style="width: 100%; 
                                   background: #000000; 
                                   color: #ffffff; 
                                   border: none; 
                                   padding: 16px 20px; 
                                   border-radius: 0; 
                                   font-weight: 700; 
                                   cursor: pointer; 
                                   transition: all 0.2s ease; 
                                   font-size: 14px; 
                                   text-transform: uppercase; 
                                   letter-spacing: 1px; 
                                   box-sizing: border-box;
                                   font-family: 'Helvetica Neue', Arial, sans-serif;"
                            onmouseover="this.style.opacity='0.85'"
                            onmouseout="this.style.opacity='1'">
                        <span id="verify-btn-text">Verify Code</span>
                        <i id="verify-btn-spinner" class="fas fa-spinner fa-spin" style="display: none;"></i>
                    </button>

                    <!-- Resend Code -->
                    <div style="text-align: center; margin-top: 25px;">
                        <p style="font-size: 14px; 
                                  color: #757575; 
                                  margin-bottom: 10px;">
                            Didn't receive the code?
                        </p>
                        <a href="/Axis/pages/auth/forgot_password.php" 
                           style="background: transparent; 
                                  border: none; 
                                  color: #000000; 
                                  font-weight: 700; 
                                  font-size: 15px; 
                                  text-decoration: underline; 
                                  cursor: pointer; 
                                  transition: all 0.2s ease;"
                           onmouseover="this.style.opacity='0.6'"
                           onmouseout="this.style.opacity='1'">
                            Resend Code
                        </a>
                    </div>

                    <!-- Back to Login -->
                    <div style="text-align: center; 
                                margin-top: 30px; 
                                padding-top: 30px; 
                                border-top: 1px solid #e5e5e5;">
                        <a href="/Axis/pages/landing/login.php" 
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
            </div>
        </div>
    </div>
</section>

<!-- Timer Script -->
<script>
    // Countdown timer (15 minutes)
    let timeLeft = 900; // 15 minutes in seconds
    const timerElement = document.getElementById('timer');
    
    function updateTimer() {
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        if (timeLeft > 0) {
            timeLeft--;
            // Change color when less than 2 minutes
            if (timeLeft < 120) {
                timerElement.style.color = '#ff0000';
            }
        } else {
            timerElement.textContent = 'EXPIRED';
            timerElement.style.color = '#ff0000';
        }
    }
    
    // Update timer every second
    setInterval(updateTimer, 1000);
    updateTimer();

    // Auto-focus first input
    document.getElementsByName('otp1')[0].focus();
    
    // Handle backspace navigation
    document.querySelectorAll('input[name^="otp"]').forEach((input, index, inputs) => {
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && input.value === '' && index > 0) {
                inputs[index - 1].focus();
            }
        });
    });
    
    // Handle OTP form submission via AJAX
    $('#otpForm').on('submit', function(e) {
        e.preventDefault();
        
        // Hide messages
        $('#error-message').hide();
        $('#warning-message').hide();
        $('#success-message').hide();
        
        // Get OTP values
        const otp = $('input[name="otp1"]').val() + 
                    $('input[name="otp2"]').val() + 
                    $('input[name="otp3"]').val() + 
                    $('input[name="otp4"]').val() + 
                    $('input[name="otp5"]').val() + 
                    $('input[name="otp6"]').val();
        
        // Validate OTP
        if (otp.length !== 6) {
            $('#error-message').text('Please enter all 6 digits').show();
            return;
        }
        
        if (!/^\d{6}$/.test(otp)) {
            $('#error-message').text('OTP must contain only numbers').show();
            return;
        }
        
        // Show loading state
        $('#verify-btn-text').hide();
        $('#verify-btn-spinner').show();
        $('#verifyBtn').prop('disabled', true);
        
        // Submit OTP to server via AJAX
        $.ajax({
            url: '/Axis/auth/verify-otp',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                email: '<?php echo htmlspecialchars($email); ?>',
                otp: otp
            }),
            success: function(response) {
                console.log('✅ OTP Verification Response:', response);
                
                // Reset button state
                $('#verify-btn-text').show();
                $('#verify-btn-spinner').hide();
                $('#verifyBtn').prop('disabled', false);
                
                if (response.success) {
                    // Show success message
                    $('#success-message').show();

                    // Redirect to change password page (via router)
                    setTimeout(function() {
                        window.location.href = '/Axis/auth/change-password';
                    }, 1500);
                } else {
                    // Show error message
                    $('#error-message').text(response.message || 'Invalid verification code').show();
                    
                    // Show remaining attempts if provided
                    if (response.remaining_attempts !== undefined) {
                        if (response.remaining_attempts > 0) {
                            const attemptText = response.remaining_attempts === 1 ? 'attempt' : 'attempts';
                            $('#warning-message')
                                .html(`<i class="fas fa-exclamation-triangle"></i> ${response.remaining_attempts} ${attemptText} remaining`)
                                .show();
                        }
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ OTP Verification Error:', error);
                console.error('Response:', xhr.responseText);
                
                // Reset button state
                $('#verify-btn-text').show();
                $('#verify-btn-spinner').hide();
                $('#verifyBtn').prop('disabled', false);
                
                let errorMessage = 'Failed to verify code. Please try again.';
                let remainingAttempts = null;
                
                try {
                    const errorData = JSON.parse(xhr.responseText);
                    if (errorData.message) {
                        errorMessage = errorData.message;
                    }
                    if (errorData.remaining_attempts !== undefined) {
                        remainingAttempts = errorData.remaining_attempts;
                    }
                } catch (e) {
                    // Use default error message
                }
                
                $('#error-message').text(errorMessage).show();
                
                // Show remaining attempts warning
                if (remainingAttempts !== null && remainingAttempts > 0) {
                    const attemptText = remainingAttempts === 1 ? 'attempt' : 'attempts';
                    $('#warning-message')
                        .html(`<i class="fas fa-exclamation-triangle"></i> ${remainingAttempts} ${attemptText} remaining`)
                        .show();
                }
            }
        });
    });
</script>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/footer.php'; ?>
