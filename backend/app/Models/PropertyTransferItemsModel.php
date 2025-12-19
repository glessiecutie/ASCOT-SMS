<?php
namespace App\Models;
use CodeIgniter\Model;

class PropertyTransferItemsModel extends Model
{
    protected $table = 'property_transfer_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'transfer_id', 'inventory_id', 'quantity', 'remarks'
    ];

    /**
     * Get all items for a specific property transfer
     * Used for PDF generation
     * Joins with inventory_master for item details
     */
    public function getByTransferId($transferId)
    {
        return $this->select('property_transfer_items.*, 
                             inventory_master.description, 
                             inventory_master.property_no, 
                             inventory_master.date_acquired')
                    ->join('inventory_master', 'inventory_master.id = property_transfer_items.inventory_id', 'left')
                    ->where('property_transfer_items.transfer_id', $transferId)
                    ->findAll();
    }

    /**
     * Get items with inventory details (alias for consistency)
     */
    public function getByTransferIdWithInventory($transferId)
    {
        return $this->select('property_transfer_items.*, 
                             inventory_master.description, 
                             inventory_master.property_no')
                    ->join('inventory_master', 'inventory_master.id = property_transfer_items.inventory_id', 'left')
                    ->where('property_transfer_items.transfer_id', $transferId)
                    ->findAll();
    }
}
