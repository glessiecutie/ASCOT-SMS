<?php namespace App\Models;

use App\Models\BaseModel;

class RsmiModel extends BaseModel
{
    protected $table      = 'rsmi';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'request_id', 'rsmi_no', 'office_id', 'fund_cluster_id', 'date',
        'issued_by', 'issued_by_name', 'issued_by_position', 'received_by_name', 'status'
    ];
    
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    
    // Enable soft deletes for RSMI reports
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';

    // Fetch items for a given RSMI record
    public function getItemsForRsmi($rsmi_id) {
        return $this->db->table('rsmi_items')
            ->where('rsmi_id', $rsmi_id)
            ->get()
            ->getResultArray();
    }

    /**
     * Get RSMI with related data for PDF generation
     */
    public function getForPdf($id)
    {
        return $this->select('rsmi.*, 
                             requests.ris_number, 
                             offices.name as office_name')
            ->join('requests', 'requests.id = rsmi.request_id', 'left')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->where('rsmi.id', $id)
            ->first();
    }

    /**
     * Create RSMI and update inventory stock in a transaction
     */
    public function createAndIssue($rsmiData, $items)
    {
        $this->db->transStart();

        try {
            // Insert RSMI record
            $rsmiId = $this->insert($rsmiData);

            if (!$rsmiId) {
                $this->db->transRollback();
                return false;
            }

            // Update inventory stock for each item
            $inventoryModel = new InventoryMasterModel();
            $itemModel = new \App\Models\RequestItemModel();

            foreach ($items as $item) {
                $qtyToIssue = isset($item->quantity_to_issue) ? 
                    (is_numeric($item->quantity_to_issue) ? (int)$item->quantity_to_issue : 0) : 0;

                if ($qtyToIssue > 0) {
                    // Get item description if not provided
                    $description = $item->description ?? null;
                    
                    if (!$description && isset($item->item_id)) {
                        $itemDetails = $itemModel->find($item->item_id);
                        $description = $itemDetails ? $itemDetails['description'] : '';
                    }

                    if ($description) {
                        // Decrement inventory stock
                        $inventoryModel->where('description', $description)
                            ->decrement('total_stock', $qtyToIssue);
                    }
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return false;
            }

            return $rsmiId;
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to create RSMI and update inventory: ' . $e->getMessage());
            return false;
        }
    }
}