<?php
namespace App\Models;
use CodeIgniter\Model;

class PropertyReturnSlipModel extends Model
{
    protected $table = 'property_return_slips';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'prs_no', 'office_id', 'return_date', 'reason', 
        'returned_by', 'received_by', 'status'
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;

    /**
     * Get PRS details for PDF generation
     * Joins with offices table
     */
    public function getForPdf($id)
    {
        return $this->select('property_return_slips.*, offices.name as office_name')
                    ->join('offices', 'offices.id = property_return_slips.office_id', 'left')
                    ->where('property_return_slips.id', $id)
                    ->first();
    }

    /**
     * Get all property return slips with office names
     */
    public function getAllWithOffices()
    {
        return $this->select('property_return_slips.*, 
                             property_return_slips.fund_cluster as fund_cluster_name, 
                             offices.name as office_name')
                    ->join('offices', 'offices.id = property_return_slips.office_id', 'left')
                    ->orderBy('property_return_slips.created_at', 'DESC')
                    ->findAll();
    }

    /**
     * Get single property return slip with items
     */
    public function getByIdWithDetails($id)
    {
        $slip = $this->select('property_return_slips.*, 
                              property_return_slips.fund_cluster as fund_cluster_name, 
                              offices.name as office_name')
                    ->join('offices', 'offices.id = property_return_slips.office_id', 'left')
                    ->where('property_return_slips.id', $id)
                    ->first();

        if ($slip) {
            // Get items
            $itemModel = new \App\Models\PropertyReturnSlipItemsModel();
            $slip['items'] = $itemModel->getByPrsIdWithInventory($id);
        }

        return $slip;
    }

    /**
     * Create property return slip with items in transaction
     */
    public function createWithItems($slipData, $items)
    {
        $this->db->transStart();

        try {
            $slipData['created_at'] = date('Y-m-d H:i:s');
            $slipData['status'] = $slipData['status'] ?? 'pending';
            
            $slipId = $this->insert($slipData);

            if (!$slipId) {
                $this->db->transRollback();
                return false;
            }

            // Insert items
            if (!empty($items)) {
                $itemModel = new \App\Models\PropertyReturnSlipItemsModel();
                foreach ($items as $item) {
                    $item['prs_id'] = $slipId;
                    $item['total_value'] = ($item['quantity'] ?? 0) * ($item['unit_value'] ?? 0);
                    $itemModel->insert($item);
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return false;
            }

            return $slipId;
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to create property return slip with items: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update property return slip
     */
    public function updateSlip($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }

    /**
     * Delete property return slip with items
     */
    public function deleteWithItems($id)
    {
        $this->db->transStart();

        try {
            // Delete items first
            $itemModel = new \App\Models\PropertyReturnSlipItemsModel();
            $itemModel->where('prs_id', $id)->delete();
            
            // Delete slip
            $this->delete($id);
            
            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return false;
            }

            return true;
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to delete property return slip with items: ' . $e->getMessage());
            return false;
        }
    }
}
