<?php
namespace App\Models;
use CodeIgniter\Model;

class RpcisModel extends Model
{
    protected $table = 'rpcis';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'request_id', 'rpci_no', 'fund_cluster', 'date', 'status'
    ];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';

    /**
     * Get RPCI with related data for PDF generation
     */
    public function getForPdf($id)
    {
        return $this->select('rpcis.*, 
                             requests.ris_number, 
                             offices.name as office_name')
            ->join('requests', 'requests.id = rpcis.request_id', 'left')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->where('rpcis.id', $id)
            ->first();
    }

    /**
     * Get RPCI with items for PDF generation
     * 
     * @param int $id RPCI ID
     * @return array|null Array with 'rpci' and 'items' or null if not found
     */
    public function getRpciWithItems(int $id)
    {
        $db = \Config\Database::connect();
        
        // Get RPCI details with fund cluster information
        $rpci = $db->table('rpcis r')
            ->select('r.*, r.fund_cluster as fund_cluster_name, r.fund_cluster as fund_cluster_code')
            ->where('r.id', $id)
            ->get()
            ->getRowArray();

        if (!$rpci) {
            return null;
        }

        // Get items for this RPCI
        $items = $db->table('rpci_items ri')
            ->select('ri.*')
            ->where('ri.rpci_id', $id)
            ->orderBy('ri.item_number', 'ASC')
            ->get()
            ->getResultArray();

        return [
            'rpci' => $rpci,
            'items' => $items
        ];
    }
}
