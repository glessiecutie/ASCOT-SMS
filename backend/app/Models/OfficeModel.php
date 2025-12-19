<?php namespace App\Models;

use CodeIgniter\Model;

class OfficeModel extends Model
{
    protected $table      = 'offices';
    protected $primaryKey = 'id';
    protected $allowedFields = ['name', 'division']; // Add division as allowed field
}