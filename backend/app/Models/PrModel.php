<?php namespace App\Models;

use App\Models\BaseModel;

class PrModel extends BaseModel
{
    protected $table      = 'purchase_requests';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'request_id', 
        'pr_number', 
        'canvassed_total_cost', 
        'status',
        'prepared_by', 
        'approved_by', 
        'approved_at',
        'initial_total_cost',
        'rejection_reason',
        'rejected_by',
        'rejected_at',
        'payment_terms',
        'delivery_terms',
        'mode_of_procurement',
        'supplier_name',
        'remarks'
    ];
    
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // No updated_at column in this table
    
    // Enable soft deletes for purchase requests
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
}