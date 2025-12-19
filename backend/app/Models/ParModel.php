<?php

namespace App\Models;

use App\Models\BaseModel;

class ParModel extends BaseModel
{
    protected $table = 'property_acknowledgement_receipts';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    protected $protectFields = true;
    protected $allowedFields = [
        'request_id',
        'office_id',
        'par_no',
        'date',
        'accountable_person',
        'location',
        'entity_name',
        'issued_by',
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
        'par_no' => 'required|string|max_length[50]',
        'date' => 'required|valid_date',
        'accountable_person' => 'required|string|max_length[255]',
        'status' => 'in_list[draft,issued,signed,cancelled]'
    ];

    protected $validationMessages = [
        'par_no' => [
            'required' => 'PAR number is required',
        ],
        'accountable_person' => [
            'required' => 'Accountable person is required',
        ]
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
}
