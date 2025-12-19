<?php

namespace App\Models;

use CodeIgniter\Model;

class IcsItemModel extends Model
{
    protected $table = 'ics_items';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'ics_id',
        'request_item_id',
        'quantity',
        'unit',
        'description',
        'property_number',
        'unit_value',
        'total_value',
        'estimated_useful_life'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    // Validation
    protected $validationRules = [
        'ics_id' => 'required|integer',
        'quantity' => 'required|decimal',
        'unit_value' => 'decimal'
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
}
