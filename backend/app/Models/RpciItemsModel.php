<?php
namespace App\Models;
use CodeIgniter\Model;

class RpciItemsModel extends Model
{
    protected $table = 'rpci_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'rpci_id', 'item_number', 'description', 'stock_number', 'unit', 'unit_value',
        'balance_per_card', 'on_hand_per_count', 'shortage_overage_qty', 'shortage_overage_value', 'remarks'
    ];

    /**
     * Get all items for a specific RPCI
     * Used for PDF generation
     */
    public function getByRpciId($rpciId)
    {
        return $this->where('rpci_id', $rpciId)
                    ->orderBy('item_number', 'ASC')
                    ->findAll();
    }
}
