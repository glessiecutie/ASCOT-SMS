<?php namespace App\Models;

use CodeIgniter\Model;

class RequestItemModel extends Model
{
    protected $table      = 'request_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'request_id', 'description', 'specification', 'unit', 
        'quantity_requested', 'quantity_issued', 'estimated_unit_cost', 
        'actual_unit_cost', 'canvassed_unit_cost', 'stock_available', 
        'is_ppe', 'form_type',
        'quantity_delivered', 'quantity_accepted', 'item_condition', 'inspection_remarks'
    ];

    /**
     * Get all items for a specific request
     * 
     * @param int $requestId
     * @return array List of request items
     */
    public function getByRequestId(int $requestId)
    {
        return $this->where('request_id', $requestId)
                    ->orderBy('id', 'ASC')
                    ->findAll();
    }
}