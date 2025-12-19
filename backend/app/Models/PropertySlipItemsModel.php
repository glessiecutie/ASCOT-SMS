<?php
namespace App\Models;
use CodeIgniter\Model;

class PropertySlipItemsModel extends Model
{
    protected $table = 'property_slip_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'property_slip_id', 'inventory_id', 'quantity', 'unit_cost', 'total_cost',
        'property_number', 'serial_number', 'remarks'
    ];

    /**
     * Get all items for a specific property slip (ICS/PAR)
     * Used for PDF generation
     * Joins with inventory_master for item description and unit
     */
    public function getByPropertySlipId($propertySlipId)
    {
        return $this->select('property_slip_items.*, inventory_master.description, inventory_master.unit')
                    ->join('inventory_master', 'inventory_master.id = property_slip_items.inventory_id', 'left')
                    ->where('property_slip_items.property_slip_id', $propertySlipId)
                    ->findAll();
    }
}
