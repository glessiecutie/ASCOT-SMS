<?php namespace App\Models;

use CodeIgniter\Model;

class RisRequirementModel extends Model
{
    protected $table      = 'ris_requirements';
    protected $primaryKey = 'id';
    protected $allowedFields = ['request_id', 'filename', 'filepath', 'uploaded_at'];
}
