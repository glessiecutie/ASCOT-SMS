<?php

namespace App\Models;

use CodeIgniter\Model;

class InspectionItemsModel extends Model
{
    protected $table = 'inspection_items';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'inspection_acceptance_id', 'iar_id', 'item_id', 'pr_item_id',
        'description', 'unit', 'quantity_ordered', 'quantity_delivered',
        'quantity_accepted', 'acceptance_status', 'condition', 'remarks'
    ];

    protected $useTimestamps = false;
    protected $dateFormat = 'datetime';
    protected $createdField = '';
    protected $updatedField = '';
    protected $deletedField = '';

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];

    /**
     * Get inspection items by IAR ID with request item details
     */
    public function getByIarId($iarId)
    {
        return $this->select('inspection_items.*, 
                             request_items.description, 
                             request_items.unit')
            ->join('request_items', 'request_items.id = inspection_items.item_id', 'left')
            ->where('inspection_items.inspection_acceptance_id', $iarId)
            ->findAll();
    }

    /**
     * Get inspection items by inspection acceptance ID
     */
    public function getByInspectionAcceptanceId($inspectionAcceptanceId)
    {
        return $this->select('inspection_items.*, 
                             request_items.description, 
                             request_items.unit,
                             request_items.specification')
            ->join('request_items', 'request_items.id = inspection_items.pr_item_id', 'left')
            ->where('inspection_items.inspection_acceptance_id', $inspectionAcceptanceId)
            ->findAll();
    }

    /**
     * Get inspection items with SCAR details
     */
    public function getWithScarDetails($iarId)
    {
        return $this->db->table('inspection_items')
            ->select('inspection_items.*, 
                     scar.id as scar_id, 
                     scar.status as scar_status, 
                     scar.quantity_defective, 
                     scar.remarks as defective_remarks, 
                     scar.remarks')
            ->join('inspection_scar scar', 
                   'scar.pr_item_id = inspection_items.pr_item_id AND scar.inspection_acceptance_id = inspection_items.inspection_acceptance_id', 
                   'left')
            ->where('inspection_items.inspection_acceptance_id', $iarId)
            ->get()
            ->getResultArray();
    }

    /**
     * Delete all items for a specific IAR
     */
    public function deleteByIarId($iarId)
    {
        return $this->where('inspection_acceptance_id', $iarId)->delete();
    }
}
