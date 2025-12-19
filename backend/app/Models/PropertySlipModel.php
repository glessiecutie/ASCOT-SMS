<?php namespace App\Models;

use CodeIgniter\Model;

class PropertySlipModel extends Model
{
    protected $table      = 'property_slips';
    protected $primaryKey = 'id';
    protected $allowedFields = ['ris_id', 'receiving_id', 'slip_number', 'slip_type', 'unit_cost', 'estimated_life_years', 'location', 'issued_by', 'received_by', 'status'];

    /**
     * Get ICS details for PDF generation
     * Joins with offices table
     */
    public function getIcsForPdf($id)
    {
        return $this->select('property_slips.*, offices.name as office_name')
                    ->join('offices', 'offices.id = property_slips.office_id', 'left')
                    ->where('property_slips.id', $id)
                    ->where('property_slips.slip_type', 'ICS')
                    ->first();
    }

    /**
     * Get PAR details for PDF generation
     * Joins with offices table
     */
    public function getParForPdf($id)
    {
        return $this->select('property_slips.*, offices.name as office_name')
                    ->join('offices', 'offices.id = property_slips.office_id', 'left')
                    ->where('property_slips.id', $id)
                    ->where('property_slips.slip_type', 'PAR')
                    ->first();
    }
}
