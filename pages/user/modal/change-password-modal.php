<!-- Change Password Modal -->
<div id="changePasswordModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 9999; opacity: 0; transition: opacity 0.3s ease;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) scale(0.9); background: #ffffff; width: 90%; max-width: 500px; border-radius: 0; box-shadow: 0 10px 40px rgba(0,0,0,0.3); transition: all 0.3s ease;">
        <!-- Modal Header -->
        <div style="padding: 30px; border-bottom: 1px solid #e5e5e5;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h2 style="font-size: 20px; font-weight: 700; color: #000000; margin: 0; text-transform: uppercase; letter-spacing: 1px;">
                    <i class="fas fa-key"></i> Change Password
                </h2>
                <button onclick="closeChangePasswordModal()" style="background: none; border: none; font-size: 24px; color: #757575; cursor: pointer; padding: 0; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; transition: color 0.2s;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Modal Body -->
        <form id="changePasswordForm" style="padding: 30px;">
            <!-- Current Password -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #000000; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                    Current Password <span style="color: #ff0000;">*</span>
                </label>
                <div style="position: relative;">
                    <input type="password" id="current-password" name="current_password" required
                           style="width: 100%; padding: 14px 45px 14px 14px; border: 1px solid #e5e5e5; border-radius: 0; font-size: 14px; transition: all 0.2s; box-sizing: border-box;">
                    <button type="button" onclick="togglePasswordVisibility('current-password')" 
                            style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #757575; cursor: pointer; padding: 0;">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <!-- New Password -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #000000; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                    New Password <span style="color: #ff0000;">*</span>
                </label>
                <div style="position: relative;">
                    <input type="password" id="new-password" name="new_password" required
                           style="width: 100%; padding: 14px 45px 14px 14px; border: 1px solid #e5e5e5; border-radius: 0; font-size: 14px; transition: all 0.2s; box-sizing: border-box;">
                    <button type="button" onclick="togglePasswordVisibility('new-password')" 
                            style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #757575; cursor: pointer; padding: 0;">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div id="password-strength" style="margin-top: 8px; font-size: 11px;"></div>
            </div>

            <!-- Confirm New Password -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #000000; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                    Confirm New Password <span style="color: #ff0000;">*</span>
                </label>
                <div style="position: relative;">
                    <input type="password" id="confirm-password" name="confirm_password" required
                           style="width: 100%; padding: 14px 45px 14px 14px; border: 1px solid #e5e5e5; border-radius: 0; font-size: 14px; transition: all 0.2s; box-sizing: border-box;">
                    <button type="button" onclick="togglePasswordVisibility('confirm-password')" 
                            style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #757575; cursor: pointer; padding: 0;">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div id="password-match" style="margin-top: 8px; font-size: 11px;"></div>
            </div>

            <!-- Password Requirements -->
            <div style="background: #f5f5f5; padding: 15px; margin-bottom: 20px; border-left: 3px solid #000000;">
                <div style="font-size: 11px; font-weight: 700; color: #000000; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                    Password Requirements:
                </div>
                <ul style="margin: 0; padding-left: 20px; font-size: 12px; color: #757575; line-height: 1.8;">
                    <li>At least 8 characters long</li>
                    <li>Contains uppercase and lowercase letters</li>
                    <li>Contains at least one number</li>
                    <li>Contains at least one special character</li>
                </ul>
            </div>

            <!-- Modal Footer -->
            <div style="display: flex; gap: 12px; margin-top: 30px;">
                <button type="button" onclick="closeChangePasswordModal()" 
                        style="flex: 1; background: #ffffff; color: #000000; border: 1px solid #e5e5e5; padding: 14px 20px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                    Cancel
                </button>
                <button type="submit" id="changePasswordSubmitBtn"
                        style="flex: 1; background: #000000; color: #ffffff; border: none; padding: 14px 20px; border-radius: 0; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">
                    Update Password
                </button>
            </div>
        </form>
    </div>
</div>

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

// Open modal
function openChangePasswordModal() {
    const modal = document.getElementById('changePasswordModal');
    modal.style.display = 'block';
    setTimeout(() => {
        modal.style.opacity = '1';
        modal.querySelector('div > div').style.transform = 'translate(-50%, -50%) scale(1)';
    }, 10);
    
    // Reset form
    document.getElementById('changePasswordForm').reset();
    document.getElementById('password-strength').innerHTML = '';
    document.getElementById('password-match').innerHTML = '';
}

// Close modal
function closeChangePasswordModal() {
    const modal = document.getElementById('changePasswordModal');
    modal.style.opacity = '0';
    modal.querySelector('div > div').style.transform = 'translate(-50%, -50%) scale(0.9)';
    setTimeout(() => {
        modal.style.display = 'none';
    }, 300);
}

// Password strength indicator
document.addEventListener('DOMContentLoaded', function() {
    const newPasswordField = document.getElementById('new-password');
    const confirmPasswordField = document.getElementById('confirm-password');
    const strengthDiv = document.getElementById('password-strength');
    const matchDiv = document.getElementById('password-match');
    
    if (newPasswordField) {
        newPasswordField.addEventListener('input', function() {
            const password = this.value;
            let missing = [];
            
            // Check all requirements
            if (password.length < 8) missing.push('At least 8 characters');
            if (!/[a-z]/.test(password)) missing.push('Lowercase letter');
            if (!/[A-Z]/.test(password)) missing.push('Uppercase letter');
            if (!/[0-9]/.test(password)) missing.push('Number');
            if (!/[^A-Za-z0-9]/.test(password)) missing.push('Special character');
            
            if (password.length === 0) {
                strengthDiv.innerHTML = '';
            } else if (missing.length > 0) {
                strengthDiv.innerHTML = '<span style="color: #ff0000;">✗ Missing: ' + missing.join(', ') + '</span>';
            } else {
                strengthDiv.innerHTML = '<span style="color: #4caf50;">✓ All requirements met</span>';
            }
            
            // Check match if confirm field has value
            if (confirmPasswordField.value) {
                checkPasswordMatch();
            }
        });
    }
    
    if (confirmPasswordField) {
        confirmPasswordField.addEventListener('input', checkPasswordMatch);
    }
    
    function checkPasswordMatch() {
        const password = newPasswordField.value;
        const confirm = confirmPasswordField.value;
        
        if (confirm.length === 0) {
            matchDiv.innerHTML = '';
        } else if (password === confirm) {
            matchDiv.innerHTML = '<span style="color: #4caf50;">✓ Passwords match</span>';
        } else {
            matchDiv.innerHTML = '<span style="color: #ff0000;">✗ Passwords do not match</span>';
        }
    }
});

// Handle form submission
document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const currentPassword = document.getElementById('current-password').value;
    const newPassword = document.getElementById('new-password').value;
    const confirmPassword = document.getElementById('confirm-password').value;
    const submitBtn = document.getElementById('changePasswordSubmitBtn');
    
    // Validation
    if (newPassword !== confirmPassword) {
        showNotification('Passwords do not match', 'error');
        return;
    }
    
    // Comprehensive password validation
    if (newPassword.length < 8) {
        showNotification('Password must be at least 8 characters long', 'error');
        return;
    }
    
    if (!/[a-z]/.test(newPassword)) {
        showNotification('Password must contain at least one lowercase letter', 'error');
        return;
    }
    
    if (!/[A-Z]/.test(newPassword)) {
        showNotification('Password must contain at least one uppercase letter', 'error');
        return;
    }
    
    if (!/[0-9]/.test(newPassword)) {
        showNotification('Password must contain at least one number', 'error');
        return;
    }
    
    if (!/[^A-Za-z0-9]/.test(newPassword)) {
        showNotification('Password must contain at least one special character', 'error');
        return;
    }
    
    // Disable button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    
    // Send AJAX request
    $.ajax({
        url: '/Axis/api/user/change-password',
        method: 'PUT',
        contentType: 'application/json',
        xhrFields: {
            withCredentials: true
        },
        data: JSON.stringify({
            current_password: currentPassword,
            new_password: newPassword
        }),
        success: function(response) {
            if (response.success) {
                showNotification(response.message || 'Password updated successfully', 'success');
                closeChangePasswordModal();
            } else {
                showNotification(response.message || 'Failed to update password', 'error');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            showNotification(response?.message || 'Failed to update password', 'error');
        },
        complete: function() {
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Update Password';
        }
    });
});
</script>
