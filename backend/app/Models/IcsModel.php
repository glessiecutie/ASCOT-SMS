<?php

namespace App\Models;

use App\Models\BaseModel;

class IcsModel extends BaseModel
{
    protected $table = 'inventory_custodian_slips';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    protected $protectFields = true;
    protected $allowedFields = [
        'request_id',
        'office_id',
        'fund_cluster_id',
        'ics_no',
        'date',
        'accountable_person',
        'entity_name',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validation
    protected $validationRules = [
        'request_id' => 'required|integer',
        'ics_no' => 'required|string|max_length[50]',
        'date' => 'required|valid_date',
        'accountable_person' => 'required|string|max_length[255]',
        'status' => 'in_list[draft,issued,signed,cancelled]'
    ];

    protected $validationMessages = [
        'ics_no' => [
            'required' => 'ICS number is required',
        ],
        'accountable_person' => [
            'required' => 'Accountable person is required',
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
