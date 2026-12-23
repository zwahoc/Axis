<!-- Set Password Modal -->
<div id="set-password-modal" class="modal"
    style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); backdrop-filter: blur(5px);">
    <div class="modal-content"
        style="background-color: #fefefe; margin: 10% auto; padding: 40px; border: 1px solid #888; width: 100%; max-width: 500px; position: relative; border-radius: 0; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <span class="close-modal" onclick="closeSetPasswordModal()"
            style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; position: absolute; right: 20px; top: 10px;">&times;</span>

        <h2
            style="font-size: 24px; font-weight: 900; margin-bottom: 30px; text-transform: uppercase; letter-spacing: 1px;">
            Set Password</h2>

        <form id="set-password-form">
            <div style="margin-bottom: 20px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; color: #000;">New
                    Password</label>
                <input type="password" name="new_password" required minlength="8"
                    style="width: 100%; padding: 12px; border: 1px solid #e5e5e5; border-radius: 0; font-size: 14px; outline: none; transition: border-color 0.2s;"
                    onfocus="this.style.borderColor='#000'" onblur="this.style.borderColor='#e5e5e5'">
            </div>

            <div style="margin-bottom: 30px;">
                <label
                    style="display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; color: #000;">Confirm
                    Password</label>
                <input type="password" name="confirm_password" required minlength="8"
                    style="width: 100%; padding: 12px; border: 1px solid #e5e5e5; border-radius: 0; font-size: 14px; outline: none; transition: border-color 0.2s;"
                    onfocus="this.style.borderColor='#000'" onblur="this.style.borderColor='#e5e5e5'">
            </div>

            <div style="display: flex; gap: 15px;">
                <button type="button" onclick="closeSetPasswordModal()"
                    style="flex: 1; padding: 14px; background: #fff; color: #000; border: 1px solid #e5e5e5; font-weight: 700; cursor: pointer; text-transform: uppercase; letter-spacing: 1px; transition: all 0.2s;">
                    Cancel
                </button>
                <button type="submit"
                    style="flex: 1; padding: 14px; background: #000; color: #fff; border: none; font-weight: 700; cursor: pointer; text-transform: uppercase; letter-spacing: 1px; transition: background 0.2s;">
                    Set Password
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openSetPasswordModal() {
        document.getElementById('set-password-modal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closeSetPasswordModal() {
        document.getElementById('set-password-modal').style.display = 'none';
        document.body.style.overflow = 'auto';
        document.getElementById('set-password-form').reset();
    }

    // Close modal when clicking outside
    window.onclick = function (event) {
        const modal = document.getElementById('set-password-modal');
        if (event.target == modal) {
            closeSetPasswordModal();
        }
    }

    // Handle form submission
    document.getElementById('set-password-form').addEventListener('submit', function (e) {
        e.preventDefault();

        const newPassword = this.new_password.value;
        const confirmPassword = this.confirm_password.value;

        if (newPassword !== confirmPassword) {
            showConfirmModal('Error', 'Passwords do not match.', null, null, { confirmText: 'OK', isDanger: true });
            return;
        }

        if (newPassword.length < 8) {
            showConfirmModal('Error', 'Password must be at least 8 characters long.', null, null, { confirmText: 'OK', isDanger: true });
            return;
        }

        // Show loading state
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerText;
        submitBtn.innerText = 'SAVING...';
        submitBtn.disabled = true;

        fetch('/Axis/api/user/set-password', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                password: newPassword
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeSetPasswordModal();
                    showConfirmModal('Success', 'Password set successfully! You can now login with your email and password.', function () {
                        window.location.reload();
                    }, null, { confirmText: 'OK' });
                } else {
                    showConfirmModal('Error', data.message || 'Failed to set password.', null, null, { confirmText: 'OK', isDanger: true });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showConfirmModal('Error', 'An unexpected error occurred.', null, null, { confirmText: 'OK', isDanger: true });
            })
            .finally(() => {
                submitBtn.innerText = originalText;
                submitBtn.disabled = false;
            });
    });
</script>