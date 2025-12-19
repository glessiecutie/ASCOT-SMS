<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\PropertySlipModel;
use App\Models\InventoryMasterModel;

class ReportingController extends ResourceController {

    // GET /ascotinventory/api/v1/reports/audit/rpcppe
    public function generateRpcppe() {
        $slipModel = new PropertySlipModel();
        
        // This query aggregates all issued property (ICS/PAR) that have NOT been condemned/disposed.
        // It joins the property_slips with the inventory master to get the current values.
        $propertyRecords = $slipModel
            ->select('property_slips.*, inv.item_category, inv.description, 
                      users.full_name as current_holder, offices.name as office_name')
            ->join('inventory_master inv', 'inv.id = property_slips.inventory_id', 'left') // Assuming link to inv master
            ->join('users', 'users.id = property_slips.received_by', 'left')
            ->join('offices', 'offices.id = users.office_id', 'left') // Assuming user is tied to an office
            ->whereIn('property_slips.slip_type', ['PAR', 'ICS'])
            ->where('property_slips.disposal_status', NULL) // Not yet condemned/disposed
            ->orderBy('property_slips.slip_number', 'ASC')
            ->findAll();

        if (empty($propertyRecords)) {
            return $this->respond(['message' => 'No active property records found for RPCPPE.'], 200);
        }

        // Simple aggregation for RPCPPE format
        $reportData = array_map(function($record) {
            return [
                'entity_name' => $record['office_name'],
                'item_description' => $record['description'],
                'property_no' => $record['slip_number'],
                'date_acquired' => substr($record['created_at'], 0, 10),
                'unit_cost' => (float)$record['unit_cost'],
                'life_years' => $record['estimated_life_years'] ?? 'N/A',
                'current_holder' => $record['current_holder'],
                'current_location' => $record['location'] ?? 'N/A',
            ];
        }, $propertyRecords);

        return $this->respond($reportData);
    }
}