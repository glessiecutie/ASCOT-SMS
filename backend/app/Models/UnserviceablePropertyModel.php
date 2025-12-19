<?php

namespace App\Models;

use CodeIgniter\Model;

class UnserviceablePropertyModel extends Model
{
    protected $table = 'iirup';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'entity_name', 'fund_cluster', 'report_date', 'accountable_officer_name',
        'accountable_officer_designation', 'station', 'inspection_officer_name',
        'inspection_date', 'witness_name', 'approved_by_name', 'status'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Get unserviceable property items
     * 
     * @param string $filter Filter type: 'pending', 'IIRUP', or 'WMR'
     * @return array List of unserviceable items
     */
    public function getUnserviceableItems(string $filter = 'pending')
    {
        $builder = $this->db->table('inventory_master im');
        $builder->select('im.id,
            im.property_number,
            im.description,
            im.specification,
            im.unit,
            im.total_stock as quantity,
            im.unit_cost,
            im.condition_status,
            im.date_acquired,
            iirup.id as iirup_id,
            wmr.id as wmr_id');
        $builder->join('iirup_items ii', 'im.id = ii.property_id', 'left');
        $builder->join('iirup', 'ii.iirup_id = iirup.id', 'left');
        $builder->join('wmr_items wi', 'im.id = wi.property_id', 'left');
        $builder->join('wmr', 'wi.wmr_id = wmr.id', 'left');
        
        if ($filter === 'pending') {
            $builder->where('im.condition_status IN ("Unserviceable", "Poor", "For Disposal")');
            $builder->where('iirup.id IS NULL');
            $builder->where('wmr.id IS NULL');
        } elseif ($filter === 'IIRUP') {
            $builder->where('iirup.id IS NOT NULL');
        } elseif ($filter === 'WMR') {
            $builder->where('wmr.id IS NOT NULL');
        }
        
        $builder->groupBy('im.id');
        $builder->orderBy('im.created_at', 'DESC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Generate IIRUP report with items
     * 
     * @param array $data Array with 'header' and 'items'
     * @return array Result with iirup_id
     * @throws \Exception On transaction failure
     */
    public function generateIIRUP(array $data)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Create IIRUP record
            $iirupData = [
                'entity_name' => $data['header']['entity_name'],
                'fund_cluster' => $data['header']['fund_cluster'],
                'report_date' => $data['header']['report_date'],
                'accountable_officer_name' => $data['header']['accountable_officer_name'],
                'accountable_officer_designation' => $data['header']['accountable_officer_designation'],
                'station' => $data['header']['station'] ?? null,
                'inspection_officer_name' => $data['header']['inspection_officer_name'],
                'inspection_date' => $data['header']['inspection_date'],
                'witness_name' => $data['header']['witness_name'],
                'approved_by_name' => $data['header']['approved_by_name'],
                'status' => 'draft',
                'created_at' => date('Y-m-d H:i:s')
            ];

            $db->table('iirup')->insert($iirupData);
            $iirupId = $db->insertID();

            // Create IIRUP items
            foreach ($data['items'] as $item) {
                $db->table('iirup_items')->insert([
                    'iirup_id' => $iirupId,
                    'property_id' => $item['property_id'],
                    'date_acquired' => $item['date_acquired'],
                    'property_number' => $item['property_number'],
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'total_cost' => $item['quantity'] * $item['unit_cost'],
                    'accumulated_depreciation' => $item['accumulated_depreciation'],
                    'accumulated_impairment_losses' => 0,
                    'carrying_amount' => ($item['quantity'] * $item['unit_cost']) - $item['accumulated_depreciation'],
                    'disposal_method' => $item['disposal_method'],
                    'appraised_value' => $item['appraised_value'],
                    'remarks' => $item['remarks']
                ]);

                // Update inventory status
                $db->table('inventory_master')
                    ->where('id', $item['property_id'])
                    ->update(['condition_status' => 'For Disposal']);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            return [
                'success' => true,
                'iirup_id' => $iirupId
            ];

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Generate IIRUP transaction error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Generate WMR report with items
     * 
     * @param array $data Array with 'header' and 'items'
     * @return array Result with wmr_id
     * @throws \Exception On transaction failure
     */
    public function generateWMR(array $data)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Create WMR record
            $wmrData = [
                'entity_name' => $data['header']['entity_name'],
                'fund_cluster' => $data['header']['fund_cluster'],
                'report_number' => $data['header']['report_number'],
                'place_of_storage' => $data['header']['place_of_storage'],
                'report_date' => $data['header']['report_date'],
                'certified_correct_by' => $data['header']['certified_correct_by'],
                'disposal_approved_by' => $data['header']['disposal_approved_by'],
                'disposal_type' => $data['header']['disposal_type'],
                'certified_correct_inspection' => $data['header']['certified_correct_inspection'],
                'witness' => $data['header']['witness'],
                'status' => 'draft',
                'created_at' => date('Y-m-d H:i:s')
            ];

            $db->table('wmr')->insert($wmrData);
            $wmrId = $db->insertID();

            // Create WMR items
            foreach ($data['items'] as $item) {
                $db->table('wmr_items')->insert([
                    'wmr_id' => $wmrId,
                    'property_id' => $item['property_id'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'description' => $item['description'],
                    'disposal_method' => $item['disposal_method'],
                    'receipt_no' => $item['receipt_no'] ?? null,
                    'receipt_date' => $item['receipt_date'] ?? null,
                    'receipt_amount' => $item['receipt_amount'] ?? 0
                ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            return [
                'success' => true,
                'wmr_id' => $wmrId
            ];

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Generate WMR transaction error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get IIRUP details with items
     * 
     * @param int $iirupId
     * @return array|null IIRUP data with items or null if not found
     */
    public function getIIRUPDetails(int $iirupId)
    {
        $db = \Config\Database::connect();
        
        $iirup = $db->table('iirup')->where('id', $iirupId)->get()->getRowArray();
        
        if (!$iirup) {
            return null;
        }

        $items = $db->table('iirup_items')->where('iirup_id', $iirupId)->get()->getResultArray();

        return [
            'iirup' => $iirup,
            'items' => $items
        ];
    }

    /**
     * Get WMR details with items
     * 
     * @param int $wmrId
     * @return array|null WMR data with items or null if not found
     */
    public function getWMRDetails(int $wmrId)
    {
        $db = \Config\Database::connect();
        
        $wmr = $db->table('wmr')->where('id', $wmrId)->get()->getRowArray();
        
        if (!$wmr) {
            return null;
        }

        $items = $db->table('wmr_items')->where('wmr_id', $wmrId)->get()->getResultArray();

        return [
            'wmr' => $wmr,
            'items' => $items
        ];
    }
}
