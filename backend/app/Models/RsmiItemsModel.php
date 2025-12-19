<?php

namespace App\Models;

use CodeIgniter\Model;

class RsmiItemsModel extends Model
{
    protected $table = 'rsmi_items';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'rsmi_id', 'item_id', 'quantity', 'unit', 'description', 'remarks'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = '';
    protected $deletedField = '';

    /**
     * Get RSMI items with request item details
     */
    public function getByRsmiId($rsmiId)
    {
        return $this->select('rsmi_items.*, 
                     request_items.description, 
                     request_items.unit')
            ->join('request_items', 'request_items.id = rsmi_items.item_id', 'left')
            ->where('rsmi_items.rsmi_id', $rsmiId)
            ->findAll();
    }
}
