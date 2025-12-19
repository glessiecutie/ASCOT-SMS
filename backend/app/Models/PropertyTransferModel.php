<?php
namespace App\Models;
use CodeIgniter\Model;

class PropertyTransferModel extends Model
{
    protected $table = 'property_transfers';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'ptr_number', 'from_office_id', 'to_office_id', 'transfer_date',
        'reason', 'approved_by', 'released_by', 'received_by', 'status'
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;

    /**
     * Get PTR details for PDF generation
     * Joins with offices table for from_office and to_office
     */
    public function getForPdf($id)
    {
        return $this->select('property_transfers.*, 
                             o_from.name as from_office, 
                             o_to.name as to_office')
                    ->join('offices o_from', 'o_from.id = property_transfers.from_office_id', 'left')
                    ->join('offices o_to', 'o_to.id = property_transfers.to_office_id', 'left')
                    ->where('property_transfers.id', $id)
                    ->first();
    }

    /**
     * Get all property transfers with office names
     */
    public function getAllWithOffices()
    {
        return $this->select('property_transfers.*, 
                             property_transfers.fund_cluster as fund_cluster_name, 
                             o_from.name as from_office_name, 
                             o_to.name as to_office_name')
                    ->join('offices o_from', 'o_from.id = property_transfers.from_office_id', 'left')
                    ->join('offices o_to', 'o_to.id = property_transfers.to_office_id', 'left')
                    ->orderBy('property_transfers.created_at', 'DESC')
                    ->findAll();
    }

    /**
     * Get single property transfer with items
     */
    public function getByIdWithDetails($id)
    {
        $transfer = $this->select('property_transfers.*, 
                                  property_transfers.fund_cluster as fund_cluster_name, 
                                  o_from.name as from_office_name, 
                                  o_to.name as to_office_name')
                        ->join('offices o_from', 'o_from.id = property_transfers.from_office_id', 'left')
                        ->join('offices o_to', 'o_to.id = property_transfers.to_office_id', 'left')
                        ->where('property_transfers.id', $id)
                        ->first();

        if ($transfer) {
            // Get items
            $itemModel = new \App\Models\PropertyTransferItemsModel();
            $transfer['items'] = $itemModel->getByTransferIdWithInventory($id);
        }

        return $transfer;
    }

    /**
     * Create property transfer with items in transaction
     */
    public function createWithItems($transferData, $items)
    {
        $this->db->transStart();

        try {
            $transferData['created_at'] = date('Y-m-d H:i:s');
            $transferData['status'] = $transferData['status'] ?? 'pending';
            
            $transferId = $this->insert($transferData);

            if (!$transferId) {
                $this->db->transRollback();
                return false;
            }

            // Insert items
            if (!empty($items)) {
                $itemModel = new \App\Models\PropertyTransferItemsModel();
                foreach ($items as $item) {
                    $item['transfer_id'] = $transferId;
                    $itemModel->insert($item);
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return false;
            }

            return $transferId;
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to create property transfer with items: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update property transfer
     */
    public function updateTransfer($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }

    /**
     * Delete property transfer with items
     */
    public function deleteWithItems($id)
    {
        $this->db->transStart();

        try {
            // Delete items first
            $itemModel = new \App\Models\PropertyTransferItemsModel();
            $itemModel->where('transfer_id', $id)->delete();
            
            // Delete transfer
            $this->delete($id);
            
            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return false;
            }

            return true;
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to delete property transfer with items: ' . $e->getMessage());
            return false;
        }
    }
}
