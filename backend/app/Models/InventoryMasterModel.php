<?php namespace App\Models;

use App\Models\BaseModel;

class InventoryMasterModel extends BaseModel
{
    protected $table      = 'inventory_master';
    protected $primaryKey = 'id';
    protected $allowedFields = ['ris_id', 'description', 'unit_cost', 'is_ppe', 'total_stock'];
    
    // Enable soft deletes for inventory master
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
}