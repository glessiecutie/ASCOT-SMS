<?php

namespace App\Models;

use CodeIgniter\Model;

class ParItemModel extends Model
{
    protected $table = 'par_items';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'par_id',
        'request_item_id',
        'quantity',
        'unit',
        'description',
        'property_number',
        'date_acquired',
        'amount'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    // Validation
    protected $validationRules = [
        'par_id' => 'required|integer',
        'quantity' => 'required|decimal',
        'amount' => 'decimal'
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
}
