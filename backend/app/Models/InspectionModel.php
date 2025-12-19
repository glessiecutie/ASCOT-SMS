<?php

namespace App\Models;

use CodeIgniter\Model;

class InspectionModel extends Model
{
    protected $table = 'inspections';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'request_id',
        'inspection_number',
        'inspection_date',
        'inspector_id',
        'inspector_name',
        'remarks',
        'status'
    ];
    
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    
    /**
     * Get inspection details with request information
     */
    public function getInspectionWithRequest($inspectionId)
    {
        return $this->select('inspections.*, requests.ris_number, requests.office_id, offices.name as office_name')
            ->join('requests', 'requests.id = inspections.request_id')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->find($inspectionId);
    }
    
    /**
     * Get all inspections for a request
     */
    public function getRequestInspections($requestId)
    {
        return $this->where('request_id', $requestId)
            ->orderBy('inspection_date', 'DESC')
            ->findAll();
    }
}
