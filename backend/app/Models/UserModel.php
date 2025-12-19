<?php namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'username', 
        'email', 
        'password', 
        'full_name', 
        'position', 
        'role', 
        'is_active',
        'first_login',
        'email_verified',
        'created_at',
        'updated_at'
    ];
    protected $useTimestamps = false;
    protected $beforeInsert = ['hashPassword'];
    protected $beforeUpdate = ['hashPassword'];

    protected function hashPassword(array $data)
    {
        if (isset($data['data']['password'])) {
            $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
        }
        return $data;
    }
    
    /**
     * Find user by email
     */
    public function findByEmail($email)
    {
        return $this->where('email', $email)->first();
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email)
    {
        return $this->where('email', $email)->countAllResults() > 0;
    }
    
    /**
     * Mark email as verified
     */
    public function markEmailVerified($userId)
    {
        return $this->update($userId, [
            'email_verified' => 1,
            'first_login' => 0
        ]);
    }
}