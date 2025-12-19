<?php

namespace App\Libraries;

use CodeIgniter\Email\Email;

class EmailService
{
    protected $email;
    protected $config;

    public function __construct()
    {
        $this->email = \Config\Services::email();
        
        // Load email configuration from .env
        $this->config = [
            'protocol'    => env('email.protocol', 'smtp'),
            'SMTPHost'    => env('email.SMTPHost', 'smtp.gmail.com'),
            'SMTPUser'    => env('email.SMTPUser', ''),
            'SMTPPass'    => env('email.SMTPPass', ''),
            'SMTPPort'    => (int)env('email.SMTPPort', 587),
            'SMTPCrypto'  => env('email.SMTPCrypto', 'tls'),
            'mailType'    => 'html',
            'charset'     => 'utf-8',
            'wordWrap'    => true,
            'newline'     => "\r\n"
        ];

        $this->email->initialize($this->config);
        $this->email->setFrom(env('email.fromEmail', 'noreply@ascot.edu.ph'), env('email.fromName', 'ASCOT Inventory System'));
    }

    /**
     * Send OTP code for email verification or first login
     */
    public function sendOTP($toEmail, $toName, $otpCode, $purpose = 'first_login')
    {
        try {
            $this->email->setTo($toEmail);
            
            $subject = '';
            $message = '';
            
            switch ($purpose) {
                case 'first_login':
                    $subject = 'Welcome to ASCOT Inventory System - Email Verification Required';
                    $message = $this->getFirstLoginOTPTemplate($toName, $otpCode);
                    break;
                case 'email_verification':
                    $subject = 'ASCOT Inventory System - Email Verification Code';
                    $message = $this->getEmailVerificationTemplate($toName, $otpCode);
                    break;
                case 'password_reset':
                    $subject = 'ASCOT Inventory System - Password Reset Verification';
                    $message = $this->getPasswordResetOTPTemplate($toName, $otpCode);
                    break;
                default:
                    $subject = 'ASCOT Inventory System - Verification Code';
                    $message = $this->getGenericOTPTemplate($toName, $otpCode);
            }
            
            $this->email->setSubject($subject);
            $this->email->setMessage($message);
            
            if ($this->email->send()) {
                return ['success' => true, 'message' => 'OTP sent successfully'];
            } else {
                log_message('error', '[EmailService::sendOTP] Failed to send: ' . $this->email->printDebugger(['headers']));
                return ['success' => false, 'message' => 'Failed to send OTP email'];
            }
        } catch (\Exception $e) {
            log_message('error', '[EmailService::sendOTP] Exception: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Email service error: ' . $e->getMessage()];
        }
    }

    /**
     * Send password reset link
     */
    public function sendPasswordResetLink($toEmail, $toName, $resetToken)
    {
        try {
            $frontendUrl = env('FRONTEND_URL', 'http://localhost:9000');
            $resetLink = $frontendUrl . '/reset-password?token=' . $resetToken;
            
            $this->email->setTo($toEmail);
            $this->email->setSubject('ASCOT Inventory System - Password Reset Request');
            $this->email->setMessage($this->getPasswordResetLinkTemplate($toName, $resetLink));
            
            if ($this->email->send()) {
                return ['success' => true, 'message' => 'Password reset link sent successfully'];
            } else {
                log_message('error', '[EmailService::sendPasswordResetLink] Failed: ' . $this->email->printDebugger(['headers']));
                return ['success' => false, 'message' => 'Failed to send password reset email'];
            }
        } catch (\Exception $e) {
            log_message('error', '[EmailService::sendPasswordResetLink] Exception: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Email service error: ' . $e->getMessage()];
        }
    }

    /**
     * Send registration confirmation email
     */
    public function sendRegistrationConfirmation($toEmail, $toName)
    {
        try {
            $this->email->setTo($toEmail);
            $this->email->setSubject('Welcome to ASCOT Inventory System');
            $this->email->setMessage($this->getRegistrationTemplate($toName));
            
            if ($this->email->send()) {
                return ['success' => true, 'message' => 'Registration confirmation sent'];
            } else {
                return ['success' => false, 'message' => 'Failed to send confirmation email'];
            }
        } catch (\Exception $e) {
            log_message('error', '[EmailService::sendRegistrationConfirmation] Exception: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Email service error'];
        }
    }

    // ========== EMAIL TEMPLATES ==========

    private function getFirstLoginOTPTemplate($name, $otpCode)
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .otp-box { background: white; border: 2px dashed #667eea; padding: 20px; text-align: center; margin: 20px 0; border-radius: 5px; }
                .otp-code { font-size: 32px; font-weight: bold; color: #667eea; letter-spacing: 5px; }
                .warning { color: #e74c3c; font-size: 14px; margin-top: 15px; }
                .footer { text-align: center; color: #7f8c8d; font-size: 12px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎉 Welcome to ASCOT Inventory System!</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>Welcome! This is your <strong>first login</strong>. To ensure the security of your account, please verify your email address using the OTP code below:</p>
                    
                    <div class='otp-box'>
                        <p style='margin: 0; color: #7f8c8d; font-size: 14px;'>Your OTP Code</p>
                        <div class='otp-code'>{$otpCode}</div>
                        <p class='warning'>⏱️ This code expires in 10 minutes</p>
                    </div>
                    
                    <p><strong>Security Tips:</strong></p>
                    <ul>
                        <li>Never share this OTP with anyone</li>
                        <li>ASCOT staff will never ask for your OTP</li>
                        <li>If you didn't request this, please contact support immediately</li>
                    </ul>
                    
                    <p>After verification, you'll have full access to the inventory management system.</p>
                    
                    <div class='footer'>
                        <p>© 2025 ASCOT Inventory Management System. All rights reserved.</p>
                        <p>This is an automated message. Please do not reply to this email.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getEmailVerificationTemplate($name, $otpCode)
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #3498db; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .otp-box { background: white; border: 2px solid #3498db; padding: 20px; text-align: center; margin: 20px 0; border-radius: 5px; }
                .otp-code { font-size: 32px; font-weight: bold; color: #3498db; letter-spacing: 5px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✉️ Email Verification</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>Please use the following OTP code to verify your email address:</p>
                    
                    <div class='otp-box'>
                        <div class='otp-code'>{$otpCode}</div>
                        <p style='color: #e74c3c; font-size: 14px; margin-top: 10px;'>Expires in 10 minutes</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getPasswordResetOTPTemplate($name, $otpCode)
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #e74c3c; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .otp-box { background: white; border: 2px solid #e74c3c; padding: 20px; text-align: center; margin: 20px 0; border-radius: 5px; }
                .otp-code { font-size: 32px; font-weight: bold; color: #e74c3c; letter-spacing: 5px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔐 Password Reset Verification</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>You requested to reset your password. Use this OTP code to proceed:</p>
                    
                    <div class='otp-box'>
                        <div class='otp-code'>{$otpCode}</div>
                        <p style='color: #e74c3c; font-size: 14px; margin-top: 10px;'>Expires in 10 minutes</p>
                    </div>
                    
                    <p><strong>⚠️ If you didn't request this, please ignore this email and secure your account.</strong></p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getPasswordResetLinkTemplate($name, $resetLink)
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #e74c3c; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .button { display: inline-block; padding: 15px 30px; background: #e74c3c; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 20px 0; }
                .link-box { background: white; border: 1px solid #ddd; padding: 15px; margin: 20px 0; border-radius: 5px; word-break: break-all; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔑 Reset Your Password</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>We received a request to reset your password for your ASCOT Inventory System account.</p>
                    <p>Click the button below to reset your password:</p>
                    
                    <div style='text-align: center;'>
                        <a href='{$resetLink}' class='button'>Reset Password</a>
                    </div>
                    
                    <p>Or copy and paste this link into your browser:</p>
                    <div class='link-box'>{$resetLink}</div>
                    
                    <p><strong>⚠️ Security Notice:</strong></p>
                    <ul>
                        <li>This link expires in 1 hour</li>
                        <li>If you didn't request this, please ignore this email</li>
                        <li>Never share this link with anyone</li>
                    </ul>
                    
                    <p style='color: #7f8c8d; font-size: 14px; margin-top: 30px;'>If the button doesn't work, copy the entire link above and paste it into your browser's address bar.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getRegistrationTemplate($name)
    {
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:9000');
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #27ae60; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✅ Registration Successful!</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>Your account has been successfully created in the ASCOT Inventory Management System.</p>
                    <p>You can now <a href='{$frontendUrl}/login'>log in</a> using your registered email and password.</p>
                    <p><strong>Note:</strong> On your first login, you'll need to verify your email address with an OTP code.</p>
                    <p>Welcome aboard!</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getGenericOTPTemplate($name, $otpCode)
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .otp-code { font-size: 32px; font-weight: bold; color: #667eea; letter-spacing: 5px; text-align: center; padding: 20px; background: #f0f0f0; border-radius: 5px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <h2>ASCOT Inventory System - Verification Code</h2>
                <p>Hello <strong>{$name}</strong>,</p>
                <p>Your verification code is:</p>
                <div class='otp-code'>{$otpCode}</div>
                <p>This code expires in 10 minutes.</p>
            </div>
        </body>
        </html>
        ";
    }

    /**
     * Send RIS Validation notification
     */
    public function sendRisValidatedNotification($toEmail, $toName, $risNumber, $validatedBy, $remarks = '')
    {
        try {
            $this->email->setTo($toEmail);
            $subject = 'RIS Approved - ' . $risNumber;
            $message = $this->getRisValidatedTemplate($toName, $risNumber, $validatedBy, $remarks);
            
            $this->email->setSubject($subject);
            $this->email->setMessage($message);
            
            if ($this->email->send()) {
                log_message('info', "RIS validated email sent to: {$toEmail}");
                return true;
            }
            
            log_message('error', 'Failed to send RIS validated email: ' . $this->email->printDebugger(['headers']));
            return false;
        } catch (\Exception $e) {
            log_message('error', 'RIS validated email error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send RIS Decline notification
     */
    public function sendRisDeclinedNotification($toEmail, $toName, $risNumber, $declinedBy, $remarks)
    {
        try {
            $this->email->setTo($toEmail);
            $subject = 'RIS Declined - ' . $risNumber;
            $message = $this->getRisDeclinedTemplate($toName, $risNumber, $declinedBy, $remarks);
            
            $this->email->setSubject($subject);
            $this->email->setMessage($message);
            
            if ($this->email->send()) {
                log_message('info', "RIS declined email sent to: {$toEmail}");
                return true;
            }
            
            log_message('error', 'Failed to send RIS declined email: ' . $this->email->printDebugger(['headers']));
            return false;
        } catch (\Exception $e) {
            log_message('error', 'RIS declined email error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send PR Approval notification
     */
    public function sendPrApprovedNotification($toEmail, $toName, $prNumber, $risNumber, $approvedBy, $remarks = '')
    {
        try {
            $this->email->setTo($toEmail);
            $subject = 'Purchase Request Approved - ' . $prNumber;
            $message = $this->getPrApprovedTemplate($toName, $prNumber, $risNumber, $approvedBy, $remarks);
            
            $this->email->setSubject($subject);
            $this->email->setMessage($message);
            
            if ($this->email->send()) {
                log_message('info', "PR approved email sent to: {$toEmail}");
                return true;
            }
            
            log_message('error', 'Failed to send PR approved email: ' . $this->email->printDebugger(['headers']));
            return false;
        } catch (\Exception $e) {
            log_message('error', 'PR approved email error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send PR Decline notification
     */
    public function sendPrDeclinedNotification($toEmail, $toName, $prNumber, $risNumber, $declinedBy, $remarks)
    {
        try {
            $this->email->setTo($toEmail);
            $subject = 'Purchase Request Declined - ' . $prNumber;
            $message = $this->getPrDeclinedTemplate($toName, $prNumber, $risNumber, $declinedBy, $remarks);
            
            $this->email->setSubject($subject);
            $this->email->setMessage($message);
            
            if ($this->email->send()) {
                log_message('info', "PR declined email sent to: {$toEmail}");
                return true;
            }
            
            log_message('error', 'Failed to send PR declined email: ' . $this->email->printDebugger(['headers']));
            return false;
        } catch (\Exception $e) {
            log_message('error', 'PR declined email error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send Procurement Verification notification
     */
    public function sendProcurementVerifiedNotification($toEmail, $toName, $prNumber, $risNumber, $status, $remarks = '')
    {
        try {
            $this->email->setTo($toEmail);
            $subject = 'Procurement Verified - ' . $prNumber;
            $message = $this->getProcurementVerifiedTemplate($toName, $prNumber, $risNumber, $status, $remarks);
            
            $this->email->setSubject($subject);
            $this->email->setMessage($message);
            
            if ($this->email->send()) {
                log_message('info', "Procurement verified email sent to: {$toEmail}");
                return true;
            }
            
            log_message('error', 'Failed to send procurement verified email: ' . $this->email->printDebugger(['headers']));
            return false;
        } catch (\Exception $e) {
            log_message('error', 'Procurement verified email error: ' . $e->getMessage());
            return false;
        }
    }

    // Email Templates

    private function getRisValidatedTemplate($name, $risNumber, $validatedBy, $remarks)
    {
        $frontendUrl = env('app.frontendURL', 'http://localhost:9000');
        $remarksHtml = !empty($remarks) ? "<p><strong>Remarks:</strong> {$remarks}</p>" : '';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #27ae60; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #27ae60; }
                .button { display: inline-block; padding: 12px 30px; background: #27ae60; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✅ RIS Validated</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>Your Requisition and Issue Slip has been validated and approved.</p>
                    <div class='info-box'>
                        <p><strong>RIS Number:</strong> {$risNumber}</p>
                        <p><strong>Validated By:</strong> {$validatedBy}</p>
                        {$remarksHtml}
                        <p><strong>Status:</strong> Validated - Ready for PR Creation</p>
                    </div>
                    <p>Your request will now proceed to the Purchase Request preparation stage.</p>
                    <a href='{$frontendUrl}/ris/list' class='button'>View My Requests</a>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getRisDeclinedTemplate($name, $risNumber, $declinedBy, $remarks)
    {
        $frontendUrl = env('app.frontendURL', 'http://localhost:9000');
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #e74c3c; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #e74c3c; }
                .button { display: inline-block; padding: 12px 30px; background: #e74c3c; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>❌ RIS Declined</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>Your Requisition and Issue Slip has been declined.</p>
                    <div class='info-box'>
                        <p><strong>RIS Number:</strong> {$risNumber}</p>
                        <p><strong>Declined By:</strong> {$declinedBy}</p>
                        <p><strong>Reason:</strong> {$remarks}</p>
                        <p><strong>Status:</strong> Declined</p>
                    </div>
                    <p>Please review the remarks and submit a new request with the necessary corrections.</p>
                    <a href='{$frontendUrl}/ris/list' class='button'>View My Requests</a>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getPrApprovedTemplate($name, $prNumber, $risNumber, $approvedBy, $remarks)
    {
        $frontendUrl = env('app.frontendURL', 'http://localhost:9000');
        $remarksHtml = !empty($remarks) ? "<p><strong>Remarks:</strong> {$remarks}</p>" : '';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #3498db; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #3498db; }
                .button { display: inline-block; padding: 12px 30px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✅ Purchase Request Approved</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>Your Purchase Request has been approved by VPAA.</p>
                    <div class='info-box'>
                        <p><strong>PR Number:</strong> {$prNumber}</p>
                        <p><strong>Related RIS:</strong> {$risNumber}</p>
                        <p><strong>Approved By:</strong> {$approvedBy}</p>
                        {$remarksHtml}
                        <p><strong>Status:</strong> Approved - Forwarded to Procurement</p>
                    </div>
                    <p>Your request will now proceed to the procurement stage for price canvassing.</p>
                    <a href='{$frontendUrl}/ris/list' class='button'>View My Requests</a>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getPrDeclinedTemplate($name, $prNumber, $risNumber, $declinedBy, $remarks)
    {
        $frontendUrl = env('app.frontendURL', 'http://localhost:9000');
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #e74c3c; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #e74c3c; }
                .button { display: inline-block; padding: 12px 30px; background: #e74c3c; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>❌ Purchase Request Declined</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>Your Purchase Request has been declined by VPAA.</p>
                    <div class='info-box'>
                        <p><strong>PR Number:</strong> {$prNumber}</p>
                        <p><strong>Related RIS:</strong> {$risNumber}</p>
                        <p><strong>Declined By:</strong> {$declinedBy}</p>
                        <p><strong>Reason:</strong> {$remarks}</p>
                        <p><strong>Status:</strong> Declined - Returned to SPMU</p>
                    </div>
                    <p>The request has been returned to SPMU Head for review and necessary corrections.</p>
                    <a href='{$frontendUrl}/ris/list' class='button'>View My Requests</a>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getProcurementVerifiedTemplate($name, $prNumber, $risNumber, $status, $remarks)
    {
        $frontendUrl = env('app.frontendURL', 'http://localhost:9000');
        $remarksHtml = !empty($remarks) ? "<p><strong>Remarks:</strong> {$remarks}</p>" : '';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #9b59b6; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #9b59b6; }
                .button { display: inline-block; padding: 12px 30px; background: #9b59b6; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✅ Procurement Verified</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$name}</strong>,</p>
                    <p>The procurement process for your request has been verified and completed.</p>
                    <div class='info-box'>
                        <p><strong>PR Number:</strong> {$prNumber}</p>
                        <p><strong>Related RIS:</strong> {$risNumber}</p>
                        <p><strong>Status:</strong> {$status}</p>
                        {$remarksHtml}
                    </div>
                    <p>Your request will proceed to the next stage of delivery and inspection.</p>
                    <a href='{$frontendUrl}/ris/list' class='button'>View My Requests</a>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}
