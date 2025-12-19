<?php

namespace App\Models;

use CodeIgniter\Model;

class InspectionScarModel extends Model
{
    protected $table = 'inspection_scar';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'inspection_acceptance_id', 'pr_item_id', 'description', 'unit',
        'quantity_delivered', 'quantity_defective', 'remarks', 'status', 'scar_reason'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Get SCAR with item details
     */
    public function getWithDetails($scarId)
    {
        return $this->find($scarId);
    }

    /**
     * Get all SCARs for a specific IAR
     */
    public function getByIarId($iarId)
    {
        return $this->where('inspection_acceptance_id', $iarId)->findAll();
    }

    /**
     * Mark SCAR as issued
     */
    public function markAsIssued($scarId)
    {
        return $this->update($scarId, ['status' => 'Issued']);
    }

    /**
     * Delete all SCARs for a specific IAR
     */
    public function deleteByIarId($iarId)
    {
        return $this->where('inspection_acceptance_id', $iarId)->delete();
    }

    /**
     * Count pending SCARs for an IAR
     */
    public function countPendingByIarId($iarId)
    {
        return $this->where('inspection_acceptance_id', $iarId)
                    ->where('status !=', 'Issued')
                    ->countAllResults();
    }
}
