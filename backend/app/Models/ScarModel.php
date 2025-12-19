<?php

namespace App\Models;

use CodeIgniter\Model;

class ScarModel extends Model
{
    protected $table = 'scars';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'request_id',
        'office_id',
        'scar_number',
        'issue_date',
        'action_required',
        'issued_by',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    // Validation
    protected $validationRules = [
        'request_id' => 'required|integer',
        'scar_number' => 'required|string|max_length[50]',
        'issue_date' => 'required|valid_date',
        'status' => 'in_list[draft,issued,closed]'
    ];

    protected $validationMessages = [
        'request_id' => [
            'required' => 'Request ID is required',
        ],
        'scar_number' => [
            'required' => 'SCAR number is required',
        ]
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];
}
