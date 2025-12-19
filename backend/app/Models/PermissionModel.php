<?php namespace App\Models;

use CodeIgniter\Model;

class PermissionModel extends Model
{
    protected $table      = 'user_permissions';
    protected $primaryKey = 'id';
    protected $allowedFields = ['user_id', 'module_code'];
}