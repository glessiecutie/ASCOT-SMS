<?php

namespace App\Models;

use CodeIgniter\Model;

class RsepiItemModel extends Model
{
    protected $table = 'rsepi_items';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'rsepi_id',
        'ics_no',
        'semi_expendable',
        'description',
        'quantity_issued',
        'unit_cost',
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
        'rsepi_id' => 'required|integer',
        'quantity_issued' => 'required|decimal',
        'unit_cost' => 'decimal',
        'amount' => 'decimal'
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;

    /**
     * Get all items for a specific RSEPI
     * Used for PDF generation
     * Joins with inventory_master for item details
     */
    public function getByRsepiId($rsepiId)
    {
        return $this->select('rsepi_items.*, inventory_master.description, inventory_master.unit')
                    ->join('inventory_master', 'inventory_master.id = rsepi_items.inventory_id', 'left')
                    ->where('rsepi_items.rsepi_id', $rsepiId)
                    ->orderBy('rsepi_items.ics_no, rsepi_items.id')
                    ->findAll();
    }
}
