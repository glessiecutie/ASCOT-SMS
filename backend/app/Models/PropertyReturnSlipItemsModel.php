<?php
namespace App\Models;
use CodeIgniter\Model;

class PropertyReturnSlipItemsModel extends Model
{
    protected $table = 'property_return_slip_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'prs_id', 'inventory_id', 'quantity', 'condition', 'remarks'
    ];

    /**
     * Get all items for a specific property return slip
     * Used for PDF generation
     * Joins with inventory_master for item details
     */
    public function getByPrsId($prsId)
    {
        return $this->select('property_return_slip_items.*, 
                             inventory_master.description, 
                             inventory_master.property_no, 
                             inventory_master.unit')
                    ->join('inventory_master', 'inventory_master.id = property_return_slip_items.inventory_id', 'left')
                    ->where('property_return_slip_items.prs_id', $prsId)
                    ->findAll();
    }

    /**
     * Get items with inventory details (alias for consistency)
     */
    public function getByPrsIdWithInventory($prsId)
    {
        return $this->select('property_return_slip_items.*, 
                             inventory_master.description, 
                             inventory_master.property_no, 
                             inventory_master.unit')
                    ->join('inventory_master', 'inventory_master.id = property_return_slip_items.inventory_id', 'left')
                    ->where('property_return_slip_items.prs_id', $prsId)
                    ->findAll();
    }
}
