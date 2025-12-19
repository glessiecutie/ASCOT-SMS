<?php
namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class UserController extends ResourceController
{
    use ResponseTrait;

    public function index()
    {
        $usertype = $this->request->getGet('usertype');
        $userModel = new UserModel();
        $builder = $userModel;
        if ($usertype) {
            $builder = $builder->where('role', $usertype);
        }
        $users = $builder->findAll();
        $result = array_map(function($u) {
            return [
                'id' => $u['id'],
                'name' => $u['name'] ?? ($u['full_name'] ?? ($u['username'] ?? '')),
                'usertype' => $u['usertype'] ?? '',
                'email' => $u['email'] ?? '',
            ];
        }, $users);
        return $this->respond($result);
    }
}
