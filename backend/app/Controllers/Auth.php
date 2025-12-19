<?php namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\UserModel;
use App\Models\UserOtpModel;
use App\Models\PasswordResetModel;
use App\Models\PermissionModel;
use App\Models\AuditLogModel;
use App\Libraries\EmailService;
use Config\Jwt as JwtConfig;
use \Firebase\JWT\JWT;

class Auth extends ResourceController {
    protected $emailService;
    protected $auditLogModel;

    public function __construct()
    {
        $this->emailService = new EmailService();
        $this->auditLogModel = new AuditLogModel();
    }
    
    /**
     * POST /ascotinventory/api/v1/auth/register
     * Register new end user (public access)
     */
    public function register()
    {
        try {
            $json = $this->request->getJSON(true);
            $email = $json['email'] ?? null;
            $password = $json['password'] ?? null;
            $fullName = $json['full_name'] ?? null;
            // Validation
            if (!$email || !$password || !$fullName) {
                return $this->fail('Email, password, and full name are required', 400);
            }
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $this->fail('Invalid email format', 400);
            }
            // Password must be alphanumeric and contain at least one special character
            if (!preg_match('/^(?=.*[a-zA-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).+$/', $password)) {
                return $this->fail('Password must be alphanumeric and contain at least one special character.', 400);
            }
            // Check if email already exists
            $userModel = new UserModel();
            if ($userModel->emailExists($email)) {
                return $this->fail('Email already registered', 400);
            }
            // Create username from email (before @)
            $username = explode('@', $email)[0];
            // Check if username exists, add number if needed
            $baseUsername = $username;
            $counter = 1;
            while ($userModel->where('username', $username)->first()) {
                $username = $baseUsername . $counter;
                $counter++;
            }
            // Create user account (EndUser role by default)
            $userId = $userModel->insert([
                'username' => $username,
                'email' => $email,
                'password' => $password, // Will be hashed by model
                'full_name' => $fullName,
                'role' => 'EndUser',
                'is_active' => 1,
                'first_login' => 1,
                'email_verified' => 0
            ]);
            if (!$userId) {
                return $this->failServerError('Failed to create user account');
            }
            // Audit log for user registration
            $this->auditLogModel->insert([
                'table_name' => 'users',
                'record_id' => $userId,
                'action' => 'register',
                'user_id' => $userId,
                'old_values' => null,
                'new_values' => json_encode(['email' => $email, 'full_name' => $fullName]),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            // Send registration confirmation email
            $this->emailService->sendRegistrationConfirmation($email, $fullName);
            return $this->respondCreated([
                'message' => 'Registration successful! Please login to verify your email.',
                'user_id' => $userId,
                'email' => $email
            ]);
        } catch (\Exception $e) {
            log_message('error', '[Auth::register] ' . $e->getMessage());
            return $this->failServerError('Registration failed: ' . $e->getMessage());
        }
    }
    
    /**
     * POST /ascotinventory/api/v1/auth/login
     * Login with email (not username) and password
     */
    public function login()
    {
        try {
            $json = $this->request->getJSON(true);
            $email = $json['email'] ?? $json['username'] ?? null; // Support both
            $password = $json['password'] ?? null;

            if (!$email || !$password) {
                return $this->fail('Email and password are required', 400);
            }

            $userModel = new UserModel();
            
            // Find by email first, fallback to username for backward compatibility
            $user = $userModel->findByEmail($email);
            if (!$user) {
                $user = $userModel->where('username', $email)->first();
            }

            if (!$user || !password_verify($password, $user['password'])) {
                return $this->failUnauthorized('Invalid email or password');
            }
            
            // Check if account is active
            if (!$user['is_active']) {
                return $this->failUnauthorized('Account is disabled. Please contact administrator.');
            }
            
            // Check if first login - require OTP verification
            if ($user['first_login'] == 1 || $user['email_verified'] == 0) {
                // Generate and send OTP
                $otpModel = new UserOtpModel();
                $otpCode = $otpModel->createOTP($user['id'], $user['email'], 'first_login');
                
                $result = $this->emailService->sendOTP($user['email'], $user['full_name'], $otpCode, 'first_login');
                
                return $this->respond([
                    'requires_otp' => true,
                    'first_login' => true,
                    'user_id' => $user['id'],
                    'email' => $user['email'],
                    'message' => 'First login detected. OTP sent to your email for verification.'
                ]);
            }
            
            // Fetch User Permissions
            $permissionModel = new PermissionModel();
            $permissions = $permissionModel->where('user_id', $user['id'])->findColumn('module_code');

            // If SuperAdmin, grant all access
            if ($user['role'] === 'SuperAdmin') {
                $permissions = ['RIS', 'PROCUREMENT', 'INSPECTION', 'INVENTORY', 'BUDGET', 'USER_MGMT'];
            }

            // Generate JWT
            $jwtConfig = new JwtConfig();
            $issuedAtTime = time();
            $tokenExpiration = $issuedAtTime + $jwtConfig->tokenExpiryTime;

            $payload = [
                'iat'  => $issuedAtTime,
                'exp'  => $tokenExpiration,
                'iss'  => $jwtConfig->issuer,
                'aud'  => $jwtConfig->audience,
                'data' => [
                    'userId' => $user['id'],
                    'role'   => $user['role'],
                    'access' => $permissions
                ]
            ];

            $token = JWT::encode($payload, $jwtConfig->secretKey, $jwtConfig->algorithm);

            // Set user_id in session for audit logging
            $session = session();
            $session->set('user_id', $user['id']);

            // Log user login activity
            $this->auditLogModel->insert([
                'table_name' => 'users',
                'record_id' => $user['id'],
                'action' => 'LOGIN',
                'user_id' => $user['id'],
                'new_values' => json_encode([
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? null
                ]),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            return $this->respond([
                'token' => $token,
                'user_data' => [
                    'id' => $user['id'],
                    'name' => $user['full_name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'position' => $user['position'],
                    'access' => $permissions
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[Auth::login] ' . $e->getMessage());
            return $this->failServerError('Login failed: ' . $e->getMessage());
        }
    }
    
    /**
     * POST /ascotinventory/api/v1/auth/verify-otp
     * Verify OTP code for first login
     */
    public function verifyOTP()
    {
        try {
            $json = $this->request->getJSON(true);
            $userId = $json['user_id'] ?? null;
            $otpCode = $json['otp_code'] ?? null;
            
            if (!$userId || !$otpCode) {
                return $this->fail('User ID and OTP code are required', 400);
            }
            
            $otpModel = new UserOtpModel();
            $isValid = $otpModel->verifyOTP($userId, $otpCode);
            
            if (!$isValid) {
                return $this->fail('Invalid or expired OTP code', 400);
            }
            
            // Mark user as email verified and not first login
            $userModel = new UserModel();
            $userModel->markEmailVerified($userId);
            
            // Get user details
            $user = $userModel->find($userId);
            
            // Generate JWT token
            $permissionModel = new PermissionModel();
            $permissions = $permissionModel->where('user_id', $user['id'])->findColumn('module_code');

            if ($user['role'] === 'SuperAdmin') {
                $permissions = ['RIS', 'PROCUREMENT', 'INSPECTION', 'INVENTORY', 'BUDGET', 'USER_MGMT'];
            }

            $jwtConfig = new JwtConfig();
            $issuedAtTime = time();
            $tokenExpiration = $issuedAtTime + $jwtConfig->tokenExpiryTime;

            $payload = [
                'iat'  => $issuedAtTime,
                'exp'  => $tokenExpiration,
                'iss'  => $jwtConfig->issuer,
                'aud'  => $jwtConfig->audience,
                'data' => [
                    'userId' => $user['id'],
                    'role'   => $user['role'],
                    'access' => $permissions
                ]
            ];

            $token = JWT::encode($payload, $jwtConfig->secretKey, $jwtConfig->algorithm);

            return $this->respond([
                'message' => 'Email verified successfully',
                'token' => $token,
                'user_data' => [
                    'id' => $user['id'],
                    'name' => $user['full_name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'access' => $permissions
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[Auth::verifyOTP] ' . $e->getMessage());
            return $this->failServerError('OTP verification failed: ' . $e->getMessage());
        }
    }
    
    /**
     * POST /ascotinventory/api/v1/auth/resend-otp
     * Resend OTP code
     */
    public function resendOTP()
    {
        try {
            $json = $this->request->getJSON(true);
            $userId = $json['user_id'] ?? null;
            
            if (!$userId) {
                return $this->fail('User ID is required', 400);
            }
            
            $userModel = new UserModel();
            $user = $userModel->find($userId);
            
            if (!$user) {
                return $this->fail('User not found', 404);
            }
            
            // Generate new OTP
            $otpModel = new UserOtpModel();
            $otpCode = $otpModel->createOTP($user['id'], $user['email'], 'first_login');
            
            // Send via email
            $result = $this->emailService->sendOTP($user['email'], $user['full_name'], $otpCode, 'first_login');
            
            if (!$result['success']) {
                return $this->failServerError($result['message']);
            }
            
            return $this->respond([
                'message' => 'OTP resent successfully to ' . $user['email']
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[Auth::resendOTP] ' . $e->getMessage());
            return $this->failServerError('Failed to resend OTP: ' . $e->getMessage());
        }
    }
    
    /**
     * POST /ascotinventory/api/v1/auth/forgot-password
     * Request password reset link
     */
    public function forgotPassword()
    {
        try {
            $json = $this->request->getJSON(true);
            $email = $json['email'] ?? null;
            
            if (!$email) {
                return $this->fail('Email is required', 400);
            }
            
            $userModel = new UserModel();
            $user = $userModel->findByEmail($email);
            
            if (!$user) {
                // Don't reveal if email exists or not (security best practice)
                return $this->respond([
                    'message' => 'If the email exists, a password reset link has been sent.'
                ]);
            }
            
            // Generate reset token
            $resetModel = new PasswordResetModel();
            $token = $resetModel->createResetToken($email);
            
            // Send reset link via email
            $result = $this->emailService->sendPasswordResetLink($email, $user['full_name'], $token);
            
            return $this->respond([
                'message' => 'If the email exists, a password reset link has been sent.'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[Auth::forgotPassword] ' . $e->getMessage());
            return $this->failServerError('Failed to process request: ' . $e->getMessage());
        }
    }
    
    /**
     * POST /ascotinventory/api/v1/auth/verify-reset-token
     * Verify if reset token is valid
     */
    public function verifyResetToken()
    {
        try {
            $json = $this->request->getJSON(true);
            $token = $json['token'] ?? null;
            
            if (!$token) {
                return $this->fail('Token is required', 400);
            }
            
            $resetModel = new PasswordResetModel();
            $resetToken = $resetModel->verifyToken($token);
            
            if (!$resetToken) {
                return $this->fail('Invalid or expired reset token', 400);
            }
            
            return $this->respond([
                'valid' => true,
                'email' => $resetToken['email']
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[Auth::verifyResetToken] ' . $e->getMessage());
            return $this->failServerError('Token verification failed: ' . $e->getMessage());
        }
    }
    
    /**
     * POST /ascotinventory/api/v1/auth/reset-password
     * Reset password using token
     */
    public function resetPassword()
    {
        try {
            $json = $this->request->getJSON(true);
            $token = $json['token'] ?? null;
            $newPassword = $json['new_password'] ?? null;
            if (!$token || !$newPassword) {
                return $this->fail('Token and new password are required', 400);
            }
            // Verify token
            $resetModel = new PasswordResetModel();
            $resetToken = $resetModel->verifyToken($token);
            if (!$resetToken) {
                return $this->fail('Invalid or expired reset token', 400);
            }
            // Update user password
            $userModel = new UserModel();
            $user = $userModel->findByEmail($resetToken['email']);
            if (!$user) {
                return $this->fail('User not found', 404);
            }
            $userModel->update($user['id'], ['password' => $newPassword]);
            // Audit log for password reset
            $this->auditLogModel->insert([
                'table_name' => 'users',
                'record_id' => $user['id'],
                'action' => 'reset_password',
                'user_id' => $user['id'],
                'old_values' => null,
                'new_values' => json_encode(['email' => $user['email']]),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            // Mark token as used
            $resetModel->markAsUsed($token);
            return $this->respond([
                'message' => 'Password reset successfully. You can now login with your new password.'
            ]);
        } catch (\Exception $e) {
            log_message('error', '[Auth::resetPassword] ' . $e->getMessage());
            return $this->failServerError('Password reset failed: ' . $e->getMessage());
        }
    }
    
    /**
     * GET /ascotinventory/api/v1/auth/check-first-login/{userId}
     * Check if user needs OTP verification
     */
    public function checkFirstLogin($userId)
    {
        try {
            $userModel = new UserModel();
            $user = $userModel->find($userId);
            
            if (!$user) {
                return $this->fail('User not found', 404);
            }
            
            return $this->respond([
                'first_login' => (bool)$user['first_login'],
                'email_verified' => (bool)$user['email_verified'],
                'requires_otp' => ($user['first_login'] == 1 || $user['email_verified'] == 0)
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[Auth::checkFirstLogin] ' . $e->getMessage());
            return $this->failServerError('Check failed: ' . $e->getMessage());
        }
    }
}