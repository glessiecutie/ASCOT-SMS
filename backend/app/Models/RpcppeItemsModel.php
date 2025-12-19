<?php
namespace App\Models;
use CodeIgniter\Model;

class RpcppeItemsModel extends Model
{
    protected $table = 'rpcppe_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'rpcppe_id', 'inventory_id', 'quantity', 'unit_value', 
        'total_value', 'remarks'
    ];

    /**
     * Get all items for a specific RPCPPE
     * Used for PDF generation
     * Joins with inventory_master for item details
     */
    public function getByRpcppeId($rpcppeId)
    {
        return $this->select('rpcppe_items.*, 
                             inventory_master.description, 
                             inventory_master.property_number, 
                             inventory_master.unit')
                    ->join('inventory_master', 'inventory_master.id = rpcppe_items.inventory_id', 'left')
                    ->where('rpcppe_items.rpcppe_id', $rpcppeId)
                    ->findAll();
    }
}
