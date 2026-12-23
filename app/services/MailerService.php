<?php
namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * MailerService
 * Handles email sending using SMTP
 * Contains business logic for email templating and delivery
 */
class MailerService
{
    private $mail;
    private $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../../config/mail_config.php';
        $this->mail = new PHPMailer(true);
        $this->configureSMTP();
    }

    /**
     * Configure SMTP settings from environment variables
     */
    private function configureSMTP(): void
    {
        try {
            $this->mail->isSMTP();
            $this->mail->Host = $this->config['smtp_host'];
            $this->mail->SMTPAuth = true;
            $this->mail->Username = $this->config['smtp_username'];
            $this->mail->Password = $this->config['smtp_password'];
            $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mail->Port = $this->config['smtp_port'];

            $this->mail->CharSet = 'UTF-8';
            $this->mail->Encoding = 'base64';

        } catch (Exception $e) {
            error_log("SMTP Configuration Error: {$e->getMessage()}");
        }
    }

    /**
     * Reset mailer for new email
     */
    private function resetMailer(): void
    {
        $this->mail->clearAddresses();
        $this->mail->clearAttachments();
        $this->mail->clearAllRecipients();
    }

    /**
     * Send OTP email for password recovery
     */
    /**
     * Send OTP email
     * 
     * @param string $toEmail
     * @param string $otp
     * @param string $type - 'password_reset', 'email_verification', 'email_change'
     */
    public function sendOTP(string $toEmail, string $otp, string $type = 'password_reset'): array
    {
        try {
            $this->resetMailer();

            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($toEmail);

            $this->mail->isHTML(true);

            // Set subject based on type
            switch ($type) {
                case 'email_verification':
                    $this->mail->Subject = 'Verify Your Email Address - AXIS';
                    break;
                case 'email_change':
                    $this->mail->Subject = 'Verify Email Change - AXIS';
                    break;
                case 'password_reset':
                default:
                    $this->mail->Subject = 'Your AXIS Password Recovery Code';
                    break;
            }

            $this->mail->Body = $this->buildOTPEmailTemplate($otp, $type);
            $this->mail->AltBody = $this->buildOTPEmailPlainText($otp, $type);

            $this->mail->send();

            return [
                'success' => true,
                'message' => 'OTP email sent successfully'
            ];

        } catch (Exception $e) {
            error_log("Email sending failed: {$this->mail->ErrorInfo}");

            return [
                'success' => false,
                'message' => 'Failed to send email: ' . $this->mail->ErrorInfo
            ];
        }
    }

    /**
     * Send welcome email
     */
    public function sendWelcomeEmail(string $toEmail, string $username): array
    {
        try {
            $this->resetMailer();

            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($toEmail);

            $this->mail->isHTML(true);
            $this->mail->Subject = 'Welcome to AXIS';
            $this->mail->Body = $this->buildWelcomeEmailTemplate($username);

            $this->mail->send();

            return ['success' => true, 'message' => 'Welcome email sent'];

        } catch (Exception $e) {
            return ['success' => false, 'message' => $this->mail->ErrorInfo];
        }
    }

    /**
     * Send generic email
     */
    public function sendEmail(string $toEmail, string $subject, string $htmlBody): bool
    {
        try {
            $this->resetMailer();

            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($toEmail);

            $this->mail->isHTML(true);
            $this->mail->Subject = $subject;
            $this->mail->Body = $htmlBody;

            $this->mail->send();

            return true;

        } catch (\Exception $e) {
            error_log('Mailer error: ' . $this->mail->ErrorInfo);
            return false;
        }
    }

    /**
     * Build OTP email HTML template
     */
    private function buildOTPEmailTemplate(string $otp, string $type): string
    {
        $title = 'Password Recovery';
        $message = 'You requested to recover your password. Use the verification code below:';

        if ($type === 'email_verification') {
            $title = 'Verify Your Email';
            $message = 'Thank you for signing up with AXIS. Please verify your email address using the code below:';
        } elseif ($type === 'email_change') {
            $title = 'Verify Email Change';
            $message = 'You requested to change your email address. Use the verification code below to confirm this change:';
        }

        return "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <div style='background: #000; padding: 20px; text-align: center;'>
                    <h1 style='color: #fff; margin: 0; font-size: 32px; letter-spacing: 2px;'>AXIS</h1>
                </div>
                <div style='padding: 40px 20px; background: #f9f9f9;'>
                    <h2 style='color: #000; margin-bottom: 20px;'>{$title}</h2>
                    <p style='color: #666; font-size: 16px; line-height: 1.6;'>
                        {$message}
                    </p>
                    <div style='background: #fff; padding: 30px; text-align: center; margin: 30px 0; border: 2px solid #000;'>
                        <div style='font-size: 14px; color: #999; text-transform: uppercase; margin-bottom: 10px;'>
                            Your Verification Code
                        </div>
                        <div style='font-size: 36px; font-weight: bold; color: #000; letter-spacing: 8px; font-family: monospace;'>
                            {$otp}
                        </div>
                    </div>
                    <p style='color: #666; font-size: 14px;'>
                        <strong>This code will expire in 15 minutes.</strong>
                    </p>
                    <p style='color: #999; font-size: 13px; margin-top: 30px;'>
                        If you didn't request this code, please ignore this email.
                    </p>
                </div>
                <div style='background: #000; padding: 20px; text-align: center;'>
                    <p style='color: #999; font-size: 12px; margin: 0;'>
                        © 2025 AXIS. All rights reserved.
                    </p>
                </div>
            </div>
        ";
    }

    /**
     * Build OTP email plain text version
     */
    private function buildOTPEmailPlainText(string $otp, string $type): string
    {
        $title = 'Your AXIS Password Recovery Code';

        if ($type === 'email_verification') {
            $title = 'Verify Your Email Address - AXIS';
        } elseif ($type === 'email_change') {
            $title = 'Verify Email Change - AXIS';
        }

        return "
                {$title}

                Your verification code is: {$otp}

                This code will expire in 15 minutes.

                If you didn't request this code, please ignore this email.

                - AXIS Team
        ";
    }

    /**
     * Build welcome email template
     */
    private function buildWelcomeEmailTemplate(string $username): string
    {
        return "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <div style='background: #000; padding: 20px; text-align: center;'>
                    <h1 style='color: #fff; margin: 0; font-size: 32px; letter-spacing: 2px;'>AXIS</h1>
                </div>
                <div style='padding: 40px 20px; background: #f9f9f9;'>
                    <h2 style='color: #000; margin-bottom: 20px;'>Welcome to AXIS, {$username}!</h2>
                    <p style='color: #666; font-size: 16px; line-height: 1.6;'>
                        Thank you for joining us. We're excited to have you on board.
                    </p>
                </div>
                <div style='background: #000; padding: 20px; text-align: center;'>
                    <p style='color: #999; font-size: 12px; margin: 0;'>
                        © 2025 AXIS. All rights reserved.
                    </p>
                </div>
            </div>
        ";
    }

    /**
     * Send order status update email
     * 
     * @param string $toEmail
     * @param string $username
     * @param string $payRefNo - Order reference number (e.g. ORD-000011)
     * @param string $oldStatus - Previous status code (e.g. 'PAID')
     * @param string $newStatus - New status code (e.g. 'SHIPPED')
     * @return array
     */
    public function sendOrderStatusUpdateEmail(
        string $toEmail,
        string $username,
        string $payRefNo,
        string $oldStatus,
        string $newStatus
    ): array {
        try {
            $this->resetMailer();

            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($toEmail);

            $this->mail->isHTML(true);
            $this->mail->Subject = "Order {$payRefNo} Status Updated - AXIS";
            $this->mail->Body = $this->buildOrderStatusEmailTemplate($username, $payRefNo, $oldStatus, $newStatus);
            $this->mail->AltBody = $this->buildOrderStatusEmailPlainText($username, $payRefNo, $oldStatus, $newStatus);

            $this->mail->send();

            return [
                'success' => true,
                'message' => 'Order status update email sent successfully'
            ];

        } catch (Exception $e) {
            error_log("Order status email failed: {$this->mail->ErrorInfo}");

            return [
                'success' => false,
                'message' => 'Failed to send email: ' . $this->mail->ErrorInfo
            ];
        }
    }

    /**
     * Build order status update email HTML template
     */
    private function buildOrderStatusEmailTemplate(
        string $username,
        string $payRefNo,
        string $oldStatus,
        string $newStatus
    ): string {
        // Map status codes to readable labels and colors
        $statusConfig = [
            'PENDING_PAYMENT' => ['label' => 'Pending Payment', 'color' => '#ffc107', 'bg' => '#fff9e6'],
            'PAID' => ['label' => 'Paid', 'color' => '#28a745', 'bg' => '#e6f7ed'],
            'SHIPPED' => ['label' => 'Shipped', 'color' => '#17a2b8', 'bg' => '#e6f6f9'],
            'DELIVERED' => ['label' => 'Delivered', 'color' => '#28a745', 'bg' => '#e6f7ed'],
            'CANCELLED' => ['label' => 'Cancelled', 'color' => '#dc3545', 'bg' => '#fde8ea'],
            'EXPIRED' => ['label' => 'Expired', 'color' => '#6c757d', 'bg' => '#f0f0f0'],
        ];

        $newStatusLabel = $statusConfig[$newStatus]['label'] ?? $newStatus;
        $newStatusColor = $statusConfig[$newStatus]['color'] ?? '#000';
        $newStatusBg = $statusConfig[$newStatus]['bg'] ?? '#f0f0f0';

        $oldStatusLabel = $statusConfig[$oldStatus]['label'] ?? $oldStatus;

        // Customize message based on new status
        $statusMessage = match ($newStatus) {
            'PAID' => 'Your payment has been successfully received. We are now preparing your order for shipment.',
            'SHIPPED' => 'Great news! Your order has been shipped and is on its way to you.',
            'DELIVERED' => 'Your order has been delivered. We hope you enjoy your purchase!',
            'CANCELLED' => 'Your order has been cancelled. If you have any questions, please contact our support team.',
            'EXPIRED' => 'Your order has expired due to payment timeout. Please place a new order if you wish to continue.',
            default => 'Your order status has been updated.'
        };

        return "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <div style='background: #000; padding: 20px; text-align: center;'>
                    <h1 style='color: #fff; margin: 0; font-size: 32px; letter-spacing: 2px;'>AXIS</h1>
                </div>
                <div style='padding: 40px 20px; background: #f9f9f9;'>
                    <h2 style='color: #000; margin-bottom: 20px;'>Order Status Updated</h2>
                    <p style='color: #666; font-size: 16px; line-height: 1.6;'>
                        Hi {$username},
                    </p>
                    <p style='color: #666; font-size: 16px; line-height: 1.6;'>
                        {$statusMessage}
                    </p>
                    
                    <div style='background: #fff; padding: 25px; margin: 25px 0; border: 1px solid #e0e0e0; border-radius: 8px;'>
                        <div style='margin-bottom: 15px;'>
                            <span style='color: #999; font-size: 12px; text-transform: uppercase;'>Order Reference</span>
                            <div style='font-size: 18px; font-weight: bold; color: #000; margin-top: 5px;'>{$payRefNo}</div>
                        </div>
                        <div style='border-top: 1px solid #e0e0e0; padding-top: 15px;'>
                            <span style='color: #999; font-size: 12px; text-transform: uppercase;'>Status</span>
                            <div style='margin-top: 8px;'>
                                <span style='color: #999; font-size: 14px; text-decoration: line-through;'>{$oldStatusLabel}</span>
                                <span style='color: #999; margin: 0 8px;'>→</span>
                                <span style='display: inline-block; padding: 6px 14px; background: {$newStatusBg}; color: {$newStatusColor}; font-weight: 600; font-size: 14px; border-radius: 20px;'>{$newStatusLabel}</span>
                            </div>
                        </div>
                    </div>
                    
                    <p style='color: #999; font-size: 13px; margin-top: 30px;'>
                        If you have any questions about your order, please contact our customer support.
                    </p>
                </div>
                <div style='background: #000; padding: 20px; text-align: center;'>
                    <p style='color: #999; font-size: 12px; margin: 0;'>
                        © 2025 AXIS. All rights reserved.
                    </p>
                </div>
            </div>
        ";
    }

    /**
     * Build order status update email plain text version
     */
    private function buildOrderStatusEmailPlainText(
        string $username,
        string $payRefNo,
        string $oldStatus,
        string $newStatus
    ): string {
        $statusLabels = [
            'PENDING_PAYMENT' => 'Pending Payment',
            'PAID' => 'Paid',
            'SHIPPED' => 'Shipped',
            'DELIVERED' => 'Delivered',
            'CANCELLED' => 'Cancelled',
            'EXPIRED' => 'Expired',
        ];

        $newStatusLabel = $statusLabels[$newStatus] ?? $newStatus;
        $oldStatusLabel = $statusLabels[$oldStatus] ?? $oldStatus;

        return "
            AXIS - Order Status Updated

            Hi {$username},

            Your order status has been updated.

            Order Reference: {$payRefNo}
            Previous Status: {$oldStatusLabel}
            New Status: {$newStatusLabel}

            If you have any questions about your order, please contact our customer support.

            - AXIS Team
        ";
    }

    /**
     * Send e-receipt email with PDF attachment
     * 
     * @param string $toEmail Recipient email
     * @param string $username Recipient name
     * @param string $payRefNo Order reference number
     * @param string $pdfContent PDF binary content
     * @param string $pdfFilename PDF filename
     * @return array
     */
    public function sendReceiptEmail(
        string $toEmail,
        string $username,
        string $payRefNo,
        string $pdfContent,
        string $pdfFilename
    ): array {
        try {
            $this->resetMailer();

            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($toEmail, $username);

            $this->mail->isHTML(true);
            $this->mail->Subject = 'Your AXIS E-Receipt - ' . $payRefNo;
            $this->mail->Body = $this->buildReceiptEmailTemplate($username, $payRefNo);
            $this->mail->AltBody = $this->buildReceiptEmailPlainText($username, $payRefNo);

            // Attach PDF
            $this->mail->addStringAttachment($pdfContent, $pdfFilename, 'base64', 'application/pdf');

            $this->mail->send();

            return [
                'success' => true,
                'message' => 'Receipt email sent successfully'
            ];

        } catch (Exception $e) {
            error_log("Receipt email sending failed: {$this->mail->ErrorInfo}");

            return [
                'success' => false,
                'message' => 'Failed to send email: ' . $this->mail->ErrorInfo
            ];
        }
    }

    /**
     * Build receipt email HTML template
     */
    private function buildReceiptEmailTemplate(string $username, string $payRefNo): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='text-align: center; padding: 20px 0; border-bottom: 2px solid #000;'>
                <h1 style='margin: 0; font-size: 28px; font-weight: 900; letter-spacing: -1px;'>AXIS</h1>
            </div>
            
            <div style='padding: 30px 0;'>
                <h2 style='margin: 0 0 20px 0; font-size: 20px; color: #000;'>Your E-Receipt</h2>
                
                <p style='margin: 0 0 15px 0;'>Hi {$username},</p>
                
                <p style='margin: 0 0 15px 0;'>Thank you for your order! Please find your e-receipt for order <strong>{$payRefNo}</strong> attached to this email.</p>
                
                <p style='margin: 0 0 15px 0;'>You can download and save this receipt for your records.</p>
                
                <div style='background: #f5f5f5; padding: 20px; margin: 20px 0;'>
                    <p style='margin: 0; font-size: 14px; color: #666;'>
                        <strong>Attachment:</strong> {$payRefNo}_Receipt.pdf
                    </p>
                </div>
                
                <p style='margin: 0 0 15px 0;'>If you have any questions about your order, please don't hesitate to contact our customer support.</p>
                
                <p style='margin: 20px 0 0 0;'>Best regards,<br><strong>The AXIS Team</strong></p>
            </div>
            
            <div style='border-top: 1px solid #e5e5e5; padding-top: 20px; text-align: center; font-size: 12px; color: #999;'>
                <p style='margin: 0;'>© " . date('Y') . " AXIS. All rights reserved.</p>
                <p style='margin: 5px 0 0 0;'>This is an automated message, please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";
    }

    /**
     * Build receipt email plain text version
     */
    private function buildReceiptEmailPlainText(string $username, string $payRefNo): string
    {
        return "
AXIS - Your E-Receipt

Hi {$username},

Thank you for your order! Please find your e-receipt for order {$payRefNo} attached to this email.

You can download and save this receipt for your records.

If you have any questions about your order, please don't hesitate to contact our customer support.

Best regards,
The AXIS Team

---
This is an automated message, please do not reply directly to this email.
        ";
    }
}
