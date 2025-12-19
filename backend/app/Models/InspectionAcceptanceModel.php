<?php

namespace App\Models;

use CodeIgniter\Model;

class InspectionAcceptanceModel extends Model
{
    protected $table = 'inspection_acceptance';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $protectFields = true;
    protected $allowedFields = [
        'pr_id', 'iar_number', 'supplier_name', 'date_received',
        'inspection_status', 'sub_inspector', 'inspected_by',
        'accepted_by', 'rejection_reason', 'rejected_by', 'rejected_at',
        'deleted_by'
    ];

    protected $useTimestamps = false;
    protected $dateFormat = 'datetime';
    protected $createdField = '';
    protected $updatedField = '';
    protected $deletedField = 'deleted_at';

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];

    /**
     * Get IAR with related data for PDF generation
     */
    public function getForPdf($id)
    {
        return $this->select('inspection_acceptance.*, 
                             offices.name as office_name, 
                             requests.fund_cluster, 
                             purchase_requests.pr_number,
                             u1.full_name as inspected_by_name,
                             u2.full_name as accepted_by_name')
            ->join('purchase_requests', 'purchase_requests.id = inspection_acceptance.pr_id', 'left')
            ->join('requests', 'requests.id = purchase_requests.request_id', 'left')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->join('users u1', 'u1.id = inspection_acceptance.inspected_by', 'left')
            ->join('users u2', 'u2.id = inspection_acceptance.accepted_by', 'left')
            ->where('inspection_acceptance.pr_id', $id)
            ->first();
    }

    /**
     * Get IAR with all related information
     */
    public function getWithRelations($id)
    {
        return $this->select('inspection_acceptance.*, 
                             purchase_requests.pr_number,
                             purchase_requests.request_id,
                             requests.ris_number,
                             requests.fund_cluster,
                             offices.name as office_name,
                             u1.full_name as inspected_by_name,
                             u2.full_name as accepted_by_name')
            ->join('purchase_requests', 'purchase_requests.id = inspection_acceptance.pr_id', 'left')
            ->join('requests', 'requests.id = purchase_requests.request_id', 'left')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->join('users u1', 'u1.id = inspection_acceptance.inspected_by', 'left')
            ->join('users u2', 'u2.id = inspection_acceptance.accepted_by', 'left')
            ->where('inspection_acceptance.id', $id)
            ->first();
    }

    /**
     * Get requests awaiting delivery for IAR creation
     * Returns requests with status 'Awaiting_Delivery' or 'IAR_Created'
     */
    public function getAwaitingDelivery()
    {
        return $this->db->table('requests r')
            ->select('r.id, r.ris_number, r.status, r.created_at,
                     o.name as office_name,
                     pr.id as pr_id, pr.pr_number, pr.canvassed_total_cost,
                     ia.id as iar_id, ia.iar_number, ia.inspection_status')
            ->join('offices o', 'o.id = r.office_id', 'left')
            ->join('purchase_requests pr', 'pr.request_id = r.id', 'left')
            ->join('inspection_acceptance ia', 'ia.pr_id = pr.id', 'left')
            ->whereIn('r.status', ['Awaiting_Delivery', 'IAR_Created'])
            ->orderBy('r.created_at', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Create IAR and update related request status
     * Returns the created IAR ID or false on failure
     */
    public function createWithRequestUpdate($data)
    {
        $this->db->transStart();

        // Create IAR record
        $this->insert($data);
        $iarId = $this->getInsertID();

        // Update request status to IAR_Created
        $pr = $this->db->table('purchase_requests')
            ->where('id', $data['pr_id'])
            ->get()
            ->getRowArray();

        if ($pr) {
            $this->db->table('requests')
                ->where('id', $pr['request_id'])
                ->update(['status' => 'IAR_Created']);
        }

        $this->db->transComplete();

        return $this->db->transStatus() ? $iarId : false;
    }

    /**
     * Get IAR by PR ID
     */
    public function getByPrId($prId)
    {
        return $this->where('pr_id', $prId)->first();
    }

    /**
     * Get IAR form data with items for a specific PR
     */
    public function getIarFormByPrId($prId)
    {
        $iar = $this->getByPrId($prId);
        
        if (!$iar) {
            // No IAR yet, return PR data with request items
            $pr = $this->db->table('purchase_requests')
                ->where('id', $prId)
                ->get()
                ->getRowArray();
            
            if (!$pr) {
                return null;
            }

            $requestItems = $this->db->table('request_items')
                ->where('request_id', $pr['request_id'])
                ->get()
                ->getResultArray();

            return [
                'items' => $requestItems,
                'supplier_name' => $pr['supplier_name'] ?? '',
                'iar_number' => '',
                'date_received' => '',
                'inspection_status' => '',
                'sub_inspector' => '',
                'accepted_by' => '',
            ];
        }

        // Get PR to find request_id
        $pr = $this->db->table('purchase_requests')
            ->where('id', $iar['pr_id'])
            ->get()
            ->getRowArray();

        // Get items with inspection details and SCAR info
        $items = $this->db->table('request_items')
            ->select('request_items.*, 
                     inspection_items.quantity_delivered, 
                     inspection_items.quantity_accepted, 
                     inspection_items.acceptance_status, 
                     inspection_items.remarks, 
                     inspection_items.inspection_acceptance_id, 
                     scar.id as scar_id, 
                     scar.quantity_defective, 
                     scar.remarks as defective_remarks, 
                     scar.status as status, 
                     scar.scar_reason')
            ->join('inspection_items', 'inspection_items.pr_item_id = request_items.id AND inspection_items.inspection_acceptance_id = ' . $iar['id'], 'left')
            ->join('inspection_scar scar', 'scar.pr_item_id = request_items.id AND scar.inspection_acceptance_id = ' . $iar['id'], 'left')
            ->where('request_items.request_id', $pr['request_id'])
            ->get()
            ->getResultArray();

        $iar['items'] = $items;
        return $iar;
    }

    /**
     * Update request status to IAR_Completed
     */
    public function updateRequestStatusToCompleted($prId)
    {
        $pr = $this->db->table('purchase_requests')
            ->where('id', $prId)
            ->get()
            ->getRowArray();

        if ($pr) {
            $this->db->table('requests')
                ->where('id', $pr['request_id'])
                ->update(['status' => 'IAR_Completed']);
            return true;
        }

        return false;
    }

    /**
     * Update request status to Issuance_of_Items (proceed to next step)
     */
    public function proceedToIssuance($iarId)
    {
        $iar = $this->find($iarId);
        if (!$iar) {
            return false;
        }

        // Check for pending SCARs
        $pendingScar = $this->db->table('inspection_scar')
            ->where('inspection_acceptance_id', $iarId)
            ->where('status !=', 'Issued')
            ->countAllResults();

        if ($pendingScar > 0) {
            return ['error' => 'Cannot proceed: All SCARs must be issued before proceeding to next step.'];
        }

        // Update request status
        $pr = $this->db->table('purchase_requests')
            ->where('id', $iar['pr_id'])
            ->get()
            ->getRowArray();

        if ($pr) {
            $this->db->table('requests')
                ->where('id', $pr['request_id'])
                ->update(['status' => 'Issuance_of_Items']);
            return true;
        }

        return false;
    }
}
