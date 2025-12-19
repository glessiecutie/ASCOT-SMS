<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\UserModel;
use App\Models\PermissionModel;

class Users extends ResourceController {
    
    protected $userModel;
    protected $permissionModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->permissionModel = new PermissionModel();
    }

    // GET /ascotinventory/api/v1/users/search?q=keyword
    public function search() {
        $q = $this->request->getGet('q');
        if (!$q || strlen($q) < 1) {
            return $this->respond([]);
        }
        // Only search active end users (role = 'EndUser')
        $users = $this->userModel
            ->select('id, full_name as name, email')
            ->where('role', 'EndUser')
            ->groupStart()
                ->like('full_name', $q)
                ->orLike('email', $q)
            ->groupEnd()
            ->where('is_active', 1)
            ->findAll(10);
        return $this->respond($users);
    }

    // POST /ascotinventory/api/v1/users/create (SuperAdmin route)
    public function create() {
        $json = (object) $this->request->getPost();
        if (empty((array)$json)) {
            $json = $this->request->getJSON();
        }
        
        // Check if email already exists
        if (isset($json->email)) {
            $existingUser = $this->userModel->where('email', $json->email)->first();
            if ($existingUser) {
                return $this->respond(['error' => 'Email already exists'], 400);
            }
        }
        
        // 1. Save User
        $userData = [
            'username' => $json->email ?? $json->username, // Use email as username
            'email' => $json->email,
            'password' => $json->password, // Hashed in Model automatically
            'full_name' => $json->full_name,
            'role' => $json->role ?? 'EndUser',
            'first_login' => $json->first_login ?? 1,
            'email_verified' => $json->email_verified ?? 0
        ];
        
        $userId = $this->userModel->insert($userData);

        if (!$userId) {
            return $this->respond(['error' => 'Failed to create user'], 500);
        }

        // 2. Save Configurable Access Modules
        if (isset($json->modules) && is_array($json->modules)) {
            foreach ($json->modules as $modCode) {
                $this->permissionModel->insert(['user_id' => $userId, 'module_code' => $modCode]);
            }
        }

        return $this->respondCreated(['message' => 'User created successfully.', 'id' => $userId]);
    }
    
    // GET /ascotinventory/api/v1/users/getUsersList
    public function getAllUserList() {
        return $this->respond($this->userModel->findAll());
    }
    
    // Placeholder for other User Management routes (e.g., update, change password)
    public function updateUserById($id) { return $this->respond(['message' => "Updating user $id is not yet implemented."]); }
    public function updateUserStatus() { return $this->respond(['message' => 'Not yet implemented.']); }
    public function ChangePassword() { return $this->respond(['message' => 'Not yet implemented.']); }
    public function getUserById($id) { return $this->respond($this->userModel->find($id)); }
    public function getUserDetails() { return $this->respond(['message' => 'Not yet implemented.']); }
    public function validatePermission() { return $this->respond(['message' => 'Not yet implemented.']); }
    public function getAccessibleMenusAPI() { return $this->respond(['message' => 'Not yet implemented.']); }
    public function updateProfile() { return $this->respond(['message' => 'Not yet implemented.']); }
    public function changePasswordProfile() { return $this->respond(['message' => 'Not yet implemented.']); }
        // POST /ascotinventory/api/v1/users/update
        public function updateUser() {
        $json = (object) $this->request->getPost();
        if (empty((array)$json)) {
            $json = $this->request->getJSON();
        }
        if (!isset($json->id)) {
            return $this->respond(['error' => 'User ID is required.'], 422);
        }
        
        $updateData = [];
        if (isset($json->email)) {
            // Check if email is already used by another user
            $existingUser = $this->userModel->where('email', $json->email)
                                             ->where('id !=', $json->id)
                                             ->first();
            if ($existingUser) {
                return $this->respond(['error' => 'Email already exists'], 400);
            }
            $updateData['email'] = $json->email;
            $updateData['username'] = $json->email; // Keep username in sync with email
        }
        if (isset($json->full_name)) $updateData['full_name'] = $json->full_name;
        if (isset($json->role)) $updateData['role'] = $json->role;
        if (isset($json->password) && $json->password !== '') $updateData['password'] = $json->password;
        if (isset($json->is_active)) $updateData['is_active'] = $json->is_active;
        if (isset($json->first_login)) $updateData['first_login'] = $json->first_login;
        if (isset($json->email_verified)) $updateData['email_verified'] = $json->email_verified;

        $result = $this->userModel->update($json->id, $updateData);
        
        // Update modules/permissions if provided
        if (isset($json->modules) && is_array($json->modules)) {
            // Remove old permissions
            $this->permissionModel->where('user_id', $json->id)->delete();
            // Add new permissions
            foreach ($json->modules as $modCode) {
                $this->permissionModel->insert(['user_id' => $json->id, 'module_code' => $modCode]);
            }
        }
        
        return $this->respond(['message' => 'User updated successfully.', 'result' => $result]);
    }
    
    // POST /ascotinventory/api/v1/users/reset-password
    public function resetPassword() {
        $json = (object) $this->request->getPost();
        if (empty((array)$json)) {
            $json = $this->request->getJSON();
        }
        
        if (!isset($json->userId) || !isset($json->newPassword)) {
            return $this->respond(['error' => 'User ID and new password are required.'], 422);
        }
        
        // Reset password and require email verification on next login
        $updateData = [
            'password' => $json->newPassword, // Will be hashed by the model
            'first_login' => 1,
            'email_verified' => 0
        ];
        
        $result = $this->userModel->update($json->userId, $updateData);
        
        if ($result) {
            return $this->respond(['message' => 'Password reset successfully. User must verify email on next login.']);
        } else {
            return $this->respond(['error' => 'Failed to reset password'], 500);
        }
    }
}
