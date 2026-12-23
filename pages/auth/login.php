<?php
// Check if password was reset successfully
if (isset($_GET['reset']) && $_GET['reset'] === 'success') {
    $_SESSION['success'] = 'Password reset successful! You can now login with your new password.';
}

include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/header.php';
?>

<!-- Load Confirm Modal Script -->
<script src="/Axis/assets/js/confirm-modal.js"></script>

<!-- Login Section - Full Width -->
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
                              margin-bottom: 0;">
                        SIGN IN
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

                <!-- Login Form -->
                <form id="loginForm" method="POST" action="" style="background: #ffffff; 
                                                      padding: 0;">
                    
                    <!-- Email Input -->
                    <div style="margin-bottom: 20px;">
                        <input type="email" 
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
                               onblur="this.style.borderColor='#e5e5e5'">
                    </div>

                    <!-- Password Input -->
                    <div style="margin-bottom: 20px;">
                        <input type="password" 
                               name="password" 
                               placeholder="Password" 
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
                               onblur="this.style.borderColor='#e5e5e5'">
                    </div>

                    <!-- Remember & Forgot Password -->
                    <div style="display: flex; 
                                justify-content: space-between; 
                                align-items: center; 
                                margin-bottom: 30px;">
                        <label style="display: flex; 
                                      align-items: center; 
                                      cursor: pointer; 
                                      font-size: 14px; 
                                      color: #757575;">
                            <input type="checkbox" 
                                   name="remember" 
                                   style="margin-right: 8px; 
                                          cursor: pointer;">
                            Keep me signed in
                        </label>
                        <a href="/Axis/pages/auth/forgot_password.php" 
                           style="color: #757575; 
                                  text-decoration: none; 
                                  font-size: 14px; 
                                  transition: all 0.2s ease;"
                           onmouseover="this.style.color='#000000'"
                           onmouseout="this.style.color='#757575'">
                            Forgot password?
                        </a>
                    </div>

                    <!-- Login Button -->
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
                        Sign In
                    </button>

                    <!-- Divider -->
                    <div style="text-align: center; 
                                margin: 30px 0; 
                                position: relative;">
                        <span style="background: #ffffff; 
                                     padding: 0 20px; 
                                     color: #757575; 
                                     font-size: 14px; 
                                     position: relative; 
                                     z-index: 1;">
                            OR
                        </span>
                        <div style="position: absolute; 
                                    top: 50%; 
                                    left: 0; 
                                    right: 0; 
                                    height: 1px; 
                                    background: #e5e5e5; 
                                    z-index: 0;"></div>
                    </div>

                    <!-- Social Login Button -->
                    <button type="button" 
                            onclick="window.location.href='/Axis/auth/google-login'"
                            style="width: 100%; 
                                   background: #ffffff; 
                                   color: #000000; 
                                   border: 1px solid #e5e5e5; 
                                   padding: 16px; 
                                   border-radius: 0; 
                                   font-weight: 600; 
                                   cursor: pointer; 
                                   transition: all 0.2s ease; 
                                   font-size: 15px; 
                                   display: flex; 
                                   align-items: center; 
                                   justify-content: center; 
                                   gap: 10px; 
                                   font-family: 'Helvetica Neue', Arial, sans-serif;"
                            onmouseover="this.style.backgroundColor='#f5f5f5'; this.style.borderColor='#000000'"
                            onmouseout="this.style.backgroundColor='#ffffff'; this.style.borderColor='#e5e5e5'">
                        <i class="fab fa-google"></i> Continue with Google
                    </button>

                    <!-- Register Link -->
                    <div style="text-align: center; 
                                margin-top: 30px; 
                                padding-top: 30px; 
                                border-top: 1px solid #e5e5e5;">
                        <p style="color: #757575; 
                                  font-size: 14px; 
                                  margin-bottom: 15px;">
                            Don't have an account?
                        </p>
                        <a href="register" 
                           style="color: #000000; 
                                  text-decoration: underline; 
                                  font-weight: 700; 
                                  font-size: 15px; 
                                  transition: all 0.2s ease;"
                           onmouseover="this.style.opacity='0.6'"
                           onmouseout="this.style.opacity='1'">
                            Create Account
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
$(document).ready(function() {
    // Form submission with AJAX
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        
        // Get form values
        var email = $('input[name="email"]').val();
        var password = $('input[name="password"]').val();
        var remember = $('input[name="remember"]').is(':checked');
        
        // Prepare data
        var data = {
            email: email,
            password: password,
            remember: remember
        };
        
        // Submit via AJAX
        $.ajax({
            url: '/Axis/auth/process_login',
            type: 'POST',
            data: JSON.stringify(data),
            contentType: 'application/json',
            dataType: 'json',
            success: function(response) {
                console.log('Success:', response);
                
                if (response.success) {
                    showConfirmModal(
                        'LOGIN SUCCESSFUL',
                        response.message || 'Welcome back!',
                        null, null, { 
                            confirmText: 'OK', 
                            cancelText: null,
                            isDanger: false,
                            redirectUrl: response.redirect || '/Axis/home'
                        }
                    );
                } else {
                    showConfirmModal(
                        'LOGIN FAILED',
                        response.message || 'Invalid email or password.',
                        null, null, { confirmText: 'OK', isDanger: true }
                    );
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', error);
                console.error('Response Text:', xhr.responseText);
                
                let errorMessage = 'An error occurred during login';
                try {
                    const response = JSON.parse(xhr.responseText);
                    errorMessage = response.message || errorMessage;
                } catch (e) {
                    errorMessage = 'Invalid email or password';
                }
                
                showConfirmModal(
                    'LOGIN ERROR',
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

<?php include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/footer.php'; ?>
