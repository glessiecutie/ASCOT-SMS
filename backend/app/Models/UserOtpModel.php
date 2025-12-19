<?php

namespace App\Models;

use CodeIgniter\Model;

class UserOtpModel extends Model
{
    protected $table = 'user_otps';
    protected $primaryKey = 'id';
    protected $allowedFields = ['user_id', 'email', 'otp_code', 'purpose', 'expires_at', 'verified', 'created_at'];
    protected $useTimestamps = false;
    
    /**
     * Generate a random 6-digit OTP code
     */
    public function generateOTP()
    {
        return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    }
    
    /**
     * Create and save OTP for user
     */
    public function createOTP($userId, $email, $purpose = 'first_login')
    {
        $otpCode = $this->generateOTP();
        $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        // Delete old unverified OTPs for this user
        $this->where('user_id', $userId)
             ->where('verified', 0)
             ->delete();
        
        $data = [
            'user_id' => $userId,
            'email' => $email,
            'otp_code' => $otpCode,
            'purpose' => $purpose,
            'expires_at' => $expiresAt,
            'verified' => 0
        ];
        
        $this->insert($data);
        
        return $otpCode;
    }
    
    /**
     * Verify OTP code
     */
    public function verifyOTP($userId, $otpCode)
    {
        $otp = $this->where('user_id', $userId)
                    ->where('otp_code', $otpCode)
                    ->where('verified', 0)
                    ->where('expires_at >', date('Y-m-d H:i:s'))
                    ->first();
        
        if (!$otp) {
            return false;
        }
        
        // Mark as verified
        $this->update($otp['id'], ['verified' => 1]);
        
        return true;
    }
    
    /**
     * Check if user has pending OTP
     */
    public function hasPendingOTP($userId)
    {
        return $this->where('user_id', $userId)
                    ->where('verified', 0)
                    ->where('expires_at >', date('Y-m-d H:i:s'))
                    ->countAllResults() > 0;
    }
}
