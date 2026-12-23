<?php include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/header.php'; ?>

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
                    <p style="font-size: 18px; 
                              font-weight: 700; 
                              color: #666666; 
                              margin-bottom: 0;
                              letter-spacing: 2px;">
                        ADMIN PORTAL
                    </p>
                </div>

                <!-- Login Form -->
                <form id="adminLoginForm" method="POST" action="" style="background: #ffffff; padding: 0;">

                    <!-- Email Input -->
                    <div style="margin-bottom: 20px;">
                        <input type="email" name="email" placeholder="Admin Email" required style="width: 100%; 
                                      padding: 16px 20px; 
                                      border: 1px solid #e5e5e5; 
                                      border-radius: 0; 
                                      background: #ffffff; 
                                      color: #000000; 
                                      font-size: 15px; 
                                      outline: none; 
                                      transition: all 0.2s ease; 
                                      font-family: 'Helvetica Neue', Arial, sans-serif;"
                            onfocus="this.style.borderColor='#000000'" onblur="this.style.borderColor='#e5e5e5'">
                    </div>

                    <!-- Password Input -->
                    <div style="margin-bottom: 30px;">
                        <input type="password" name="password" placeholder="Password" required style="width: 100%; 
                                      padding: 16px 20px; 
                                      border: 1px solid #e5e5e5; 
                                      border-radius: 0; 
                                      background: #ffffff; 
                                      color: #000000; 
                                      font-size: 15px; 
                                      outline: none; 
                                      transition: all 0.2s ease; 
                                      font-family: 'Helvetica Neue', Arial, sans-serif;"
                            onfocus="this.style.borderColor='#000000'" onblur="this.style.borderColor='#e5e5e5'">
                    </div>

                    <!-- Login Button -->
                    <button type="submit" style="width: 100%; 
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
                        Access Dashboard
                    </button>

                    <!-- Back to Site -->
                    <div style="text-align: center; margin-top: 30px;">
                        <a href="/Axis/home" style="color: #999999; 
                                  text-decoration: none; 
                                  font-size: 13px;
                                  transition: color 0.2s ease;" onmouseover="this.style.color='#000000'"
                            onmouseout="this.style.color='#999999'">
                            &larr; Back to Site
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
    $(document).ready(function () {
        // Form submission with AJAX
        $('#adminLoginForm').on('submit', function (e) {
            e.preventDefault();

            // Get form values
            var email = $('input[name="email"]').val();
            var password = $('input[name="password"]').val();

            // Prepare data
            var data = {
                email: email,
                password: password
            };

            // Submit via AJAX
            $.ajax({
                url: '/Axis/admin/process_login',
                type: 'POST',
                data: JSON.stringify(data),
                contentType: 'application/json',
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        window.location.href = response.redirect || '/Axis/admin/dashboard';
                    } else {
                        showConfirmModal(
                            'ACCESS DENIED',
                            response.message || 'Invalid credentials or insufficient permissions.',
                            null, null, { confirmText: 'OK', isDanger: true }
                        );
                    }
                },
                error: function (xhr, status, error) {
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
</script>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/Axis/pages/includes/footer.php'; ?>