<?php namespace App\Models;

use App\Models\BaseModel;

class PurchaseRequestModel extends BaseModel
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
        'created_at',
        'initial_total_cost',
        'payment_terms',
        'supplier_name',
        'delivery_terms',
        'mode_of_procurement',
        'rejection_reason',
        'remarks',
        'rejected_by',
        'rejected_at',
        'deleted_at',
        'deleted_by'
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // No updated_at column in this table
    
    // Enable soft deletes for purchase requests
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';

    public function getRequestDetails($id) {
        return $this->select('*')
                    ->where('request_id', $id)
                    ->first();
    }

    /**
     * Get PR with related data for PDF generation
     */
    public function getForPdf($id)
    {
        return $this->select('purchase_requests.*, 
                             offices.name as office_name, 
                             requests.fund_cluster, 
                             requests.purpose, 
                             u1.full_name as prepared_by_name, 
                             u2.full_name as approved_by_name')
            ->join('requests', 'requests.id = purchase_requests.request_id', 'left')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->join('users u1', 'u1.id = purchase_requests.prepared_by', 'left')
            ->join('users u2', 'u2.id = purchase_requests.approved_by', 'left')
            ->where('purchase_requests.id', $id)
            ->first();
    }
}
