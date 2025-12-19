<?php

namespace App\Models;

use CodeIgniter\Model;

class RsepiModel extends Model
{
    protected $table = 'rsepi';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'request_id',
        'entity_name',
        'serial_no',
        'date',
        'total_amount',
        'certified_by',
        'posted_by'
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
        'serial_no' => 'required|string|max_length[50]',
        'date' => 'required|valid_date',
        'total_amount' => 'decimal'
    ];

    protected $validationMessages = [
        'serial_no' => [
            'required' => 'Serial number is required',
        ]
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;

    /**
     * Get RSEPI details for PDF generation
     */
    public function getForPdf($id)
    {
        return $this->find($id);
    }
}
