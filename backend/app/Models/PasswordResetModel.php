<?php

namespace App\Models;

use CodeIgniter\Model;

class PasswordResetModel extends Model
{
    protected $table = 'password_reset_tokens';
    protected $primaryKey = 'id';
    protected $allowedFields = ['email', 'token', 'expires_at', 'used', 'used_at', 'created_at'];
    protected $useTimestamps = false;
    
    /**
     * Generate a secure random token
     */
    public function generateToken()
    {
        return bin2hex(random_bytes(32)); // 64-character hex string
    }
    
    /**
     * Create password reset token
     */
    public function createResetToken($email)
    {
        $token = $this->generateToken();
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Delete old unused tokens for this email
        $this->where('email', $email)
             ->where('used', 0)
             ->delete();
        
        $data = [
            'email' => $email,
            'token' => $token,
            'expires_at' => $expiresAt,
            'used' => 0
        ];
        
        $this->insert($data);
        
        return $token;
    }
    
    /**
     * Verify reset token
     */
    public function verifyToken($token)
    {
        $resetToken = $this->where('token', $token)
                           ->where('used', 0)
                           ->where('expires_at >', date('Y-m-d H:i:s'))
                           ->first();
        
        return $resetToken ? $resetToken : null;
    }
    
    /**
     * Mark token as used
     */
    public function markAsUsed($token)
    {
        return $this->where('token', $token)
                    ->set(['used' => 1, 'used_at' => date('Y-m-d H:i:s')])
                    ->update();
    }
    
    /**
     * Clean up expired tokens (can be called via cron job)
     */
    public function cleanupExpired()
    {
        return $this->where('expires_at <', date('Y-m-d H:i:s'))
                    ->delete();
    }
}
