<?php namespace App\Models;

use App\Models\BaseModel;

class RequestModel extends BaseModel
{
    protected $table      = 'requests';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'ris_number',
        'user_id',
        'office_id',
        'fund_cluster',
        'purpose',
        'status',
        'division',
        'approved_by',
        'validated_by',
        'budget_approved_by',
        'vpaa_approved_by',
        'issued_by',
        'received_by',
        'decline_reason',
        'declined_by',
        'declined_at',
        'deleted_at',
        'deleted_by'
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    
    // Enable soft deletes for requests
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    
    // Add join methods for fetching comprehensive RIS view if needed
    public function getRequestDetails($id) {
        return $this->select('requests.*, offices.name as office_name')
                    ->join('offices', 'offices.id = requests.office_id')
                    ->find($id);
    }

    /**
     * Get RIS with related data for PDF generation
     */
    public function getForPdf($id)
    {
        return $this->select('requests.*, 
                             offices.name as office_name, 
                             a.full_name as requested_by_name,
                             a.position as requested_by_position,
                             b.full_name as approved_by_name,
                             b.position as approved_by_position,
                             c.full_name as issued_by_name,
                             c.position as issued_by_position,
                             d.full_name as received_by_name,
                             d.position as received_by_position')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->join('users a', 'a.id = requests.user_id', 'left')
            ->join('users b', 'b.id = requests.validated_by', 'left')
            ->join('users c', 'c.id = requests.issued_by', 'left')
            ->join('users d', 'd.id = requests.received_by', 'left')
            ->where('requests.id', $id)
            ->first();
    }

    /**
     * Get requests ready for drafting PR (submitted but no PR created yet)
     */
    public function getReadyForDrafting()
    {
        return $this->select('requests.*, offices.name as office_name')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->where('requests.status', 'Submitted')
            ->whereNotIn('requests.id', function($builder) {
                $builder->select('request_id')->from('purchase_requests');
            })
            ->findAll();
    }

    /**
     * Get requests by user with optional status filter
     */
    public function listByUser($userId = null, $statuses = null)
    {
        $builder = $this->select('requests.*, 
                                 offices.name as office_name, 
                                 users.full_name as requestor_name')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->join('users', 'users.id = requests.user_id', 'left');

        if ($userId) {
            $builder->where('requests.user_id', $userId);
        }

        if ($statuses && is_array($statuses)) {
            $builder->whereIn('requests.status', $statuses);
        }

        return $builder->findAll();
    }

    /**
     * Get all requests with comprehensive details
     */
    public function getAllWithDetails($userId = null)
    {
        return $this->select('requests.*, 
                             offices.name as office_name, 
                             users.full_name as requestor_name, 
                             users.email as requestor_email,
                             fc.code as fund_code, 
                             fc.description as fund_description,
                             CONCAT(fc.code, " - ", fc.description) as fund_cluster_display')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->join('users', 'users.id = requests.user_id', 'left')
            ->join('fund_clusters fc', 'fc.code = requests.fund_cluster', 'left')
            ->where('requests.user_id', $userId)
            ->orderBy('requests.created_at', 'DESC')
            ->findAll();
    }

    /**
     * Get requests ready for issuance (Partial_Delivery or Completed)
     */
    public function getReadyForIssuance()
    {
        return $this->select('requests.id, requests.ris_number, users.full_name as requestor_name')
            ->join('users', 'users.id = requests.user_id', 'left')
            ->whereIn('requests.status', ['Partial_Delivery', 'Completed'])
            ->findAll();
    }

    /**
     * Get single RIS with full details including fund cluster
     */
    public function getWithFullDetails($id)
    {
        return $this->select('requests.*, 
                             offices.name as office_name,
                             users.full_name as requestor_name, 
                             users.username as requestor_username,
                             fund_clusters.code as fund_code, 
                             fund_clusters.description as fund_description,
                             CONCAT(fund_clusters.code, " - ", 
                             fund_clusters.description) as fund_cluster_display,
                             purchase_requests.pr_number as linked_pr_number,
                             purchase_requests.supplier_name as linked_pr_supplier')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->join('users', 'users.id = requests.user_id', 'left')
            ->join('purchase_requests', 'purchase_requests.request_id = requests.id', 'left')
            ->join('fund_clusters', 'fund_clusters.code = requests.fund_cluster', 'left')
            ->where('requests.id', $id)
            ->first();
    }

    /**
     * Get RIS list with filters
     */
    public function getListWithFilters($status = null, $officeId = null)
    {
        $builder = $this->db->table('requests r')
            ->select('r.*, 
                o.name as office_name, 
                u.full_name as requested_by_name,
                r.fund_cluster,
                fc.code as fund_code,
                fc.description as fund_description,
                CONCAT(fc.code, " - ", fc.description) as fund_cluster_display,
                validator.full_name as validated_by_name,
                (SELECT COUNT(*) FROM ris_requirements WHERE request_id = r.id) as requirements_count')
            ->join('offices o', 'o.id = r.office_id', 'left')
            ->join('users u', 'u.id = r.user_id', 'left')
            ->join('fund_clusters fc', 'fc.code = r.fund_cluster', 'left')
            ->join('users validator', 'validator.id = r.validated_by', 'left');

        if ($status) {
            $builder->where('r.status', $status);
        }

        if ($officeId) {
            $builder->where('r.office_id', $officeId);
        }

        $builder->orderBy('r.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Generate next RIS number for today
     */
    public function generateRisNumber()
    {
        $today = date('Ymd');
        $countToday = $this->where('DATE(created_at)', date('Y-m-d'))->countAllResults();
        return 'RIS-' . $today . '-' . str_pad($countToday + 1, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Create RIS with items in transaction
     */
    public function createWithItems($risData, $items)
    {
        $this->db->transStart();

        try {
            // Generate RIS number
            $risData['ris_number'] = $this->generateRisNumber();
            
            // Insert RIS
            $requestId = $this->insert($risData);

            if (!$requestId) {
                $this->db->transRollback();
                return false;
            }

            // Insert items
            $requestItemModel = new \App\Models\RequestItemModel();
            foreach ($items as $item) {
                $item['request_id'] = $requestId;
                $requestItemModel->insert($item);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return false;
            }

            return $requestId;
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to create RIS with items: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get budget receipts with office name and calculated totals
     */
    public function getBudgetReceipts($statuses = ['Sent_to_Budget'])
    {
        return $this->db->table('requests r')
            ->select('r.id, 
                     r.ris_number, 
                     r.status, 
                     r.created_at,
                     o.name as office_name,
                     SUM(COALESCE(ri.actual_unit_cost, ri.estimated_unit_cost) * ri.quantity_requested) as total_amount,
                     COUNT(DISTINCT ri.id) as item_count')
            ->join('offices o', 'o.id = r.office_id', 'left')
            ->join('request_items ri', 'ri.request_id = r.id', 'left')
            ->whereIn('r.status', $statuses)
            ->groupBy('r.id, r.ris_number, r.status, r.created_at, o.name')
            ->orderBy('r.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get receipt with full details including items and calculated total
     */
    public function getReceiptWithDetails($requestId)
    {
        $receipt = $this->select('requests.*, offices.name as office_name')
            ->join('offices', 'offices.id = requests.office_id', 'left')
            ->where('requests.id', $requestId)
            ->first();

        if (!$receipt) {
            return null;
        }

        // Get items
        $items = $this->db->table('request_items')
            ->where('request_id', $requestId)
            ->get()
            ->getResultArray();

        // Calculate total
        $totalAmount = 0;
        foreach ($items as $item) {
            $unitCost = $item['actual_unit_cost'] ?? $item['estimated_unit_cost'] ?? 0;
            $totalAmount += $unitCost * $item['quantity_requested'];
        }

        $receipt['items'] = $items;
        $receipt['total_amount'] = $totalAmount;

        // Fetch document numbers from related tables
        // Use correct foreign key columns for each document table
        $docTables = [
            // IAR: inspection_acceptance.pr_id links to purchase_requests.id, which links to requests.id
            'iar_number' => [
                'table' => 'inspection_acceptance',
                'field' => 'iar_number',
                'fk' => 'pr_id',
                'lookup' => function($db, $requestId) {
                    // Find PR for this request
                    $pr = $db->table('purchase_requests')->where('request_id', $requestId)->get()->getRowArray();
                    if ($pr) {
                        $iar = $db->table('inspection_acceptance')->where('pr_id', $pr['id'])->get()->getRowArray();
                        return $iar['iar_number'] ?? '';
                    }
                    return '';
                }
            ],
            // RSMI: rsmi.request_id links to requests.id
            'rsmi_number' => [
                'table' => 'rsmi',
                'field' => 'rsmi_no',
                'fk' => 'request_id',
                'lookup' => function($db, $requestId) {
                    $rsmi = $db->table('rsmi')->where('request_id', $requestId)->get()->getRowArray();
                    return $rsmi['rsmi_no'] ?? '';
                }
            ],
            // RSEPI: rsepi.request_id links to requests.id
            'rsepi_number' => [
                'table' => 'rsepi',
                'field' => 'rsepi_number',
                'fk' => 'request_id',
                'lookup' => function($db, $requestId) {
                    $rsepi = $db->table('rsepi')->where('request_id', $requestId)->get()->getRowArray();
                    return $rsepi['rsepi_number'] ?? '';
                }
            ],
            // RPCPPE: report_of_physical_count_ppe.request_id links to requests.id
            'rpcppe_number' => [
                'table' => 'report_of_physical_count_ppe',
                'field' => 'rpcppe_no',
                'fk' => 'request_id',
                'lookup' => function($db, $requestId) {
                    $rpcppe = $db->table('report_of_physical_count_ppe')->where('request_id', $requestId)->get()->getRowArray();
                    return $rpcppe['rpcppe_no'] ?? '';
                }
            ],
            // RPCI: rpcis.request_id links to requests.id
            'rpci_number' => [
                'table' => 'rpcis',
                'field' => 'rpci_no',
                'fk' => 'request_id',
                'lookup' => function($db, $requestId) {
                    $rpci = $db->table('rpcis')->where('request_id', $requestId)->get()->getRowArray();
                    return $rpci['rpci_no'] ?? '';
                }
            ],
        ];
        foreach ($docTables as $key => $info) {
            $receipt[$key] = $info['lookup']($this->db, $requestId);
        }

        return $receipt;
    }

    /**
     * Get all related documents for a receipt
     */
    public function getRelatedDocuments($requestId)
    {
        $documents = [];
        
        $mappings = [
            [
                'table' => 'purchase_requests',
                'type' => 'pr',
                'label' => 'PR - Purchase Request',
                'number_field' => 'pr_number',
                'color' => 'purple'
            ],
            [
                'table' => 'inspection_acceptance_reports',
                'type' => 'iar',
                'label' => 'IAR - Inspection & Acceptance Report',
                'number_field' => 'iar_number',
                'color' => 'orange'
            ],
            [
                'table' => 'inventory_custodian_slips',
                'type' => 'ics',
                'label' => 'ICS - Inventory Custodian Slip',
                'number_field' => 'ics_number',
                'color' => 'teal'
            ],
            [
                'table' => 'report_of_supplies_materials_issued',
                'type' => 'rsmi',
                'label' => 'RSMI',
                'number_field' => 'rsmi_no',
                'color' => 'green'
            ],
            [
                'table' => 'property_acknowledgement_receipts',
                'type' => 'par',
                'label' => 'PAR',
                'number_field' => 'par_number',
                'color' => 'indigo'
            ],
            [
                'table' => 'report_of_semi_expendable_property_issued',
                'type' => 'rsepi',
                'label' => 'RSEPI',
                'number_field' => 'rsepi_number',
                'color' => 'pink'
            ],
            [
                'table' => 'report_of_physical_count_inventory',
                'type' => 'rpci',
                'label' => 'RPCI',
                'number_field' => 'rpci_no',
                'color' => 'brown'
            ],
            [
                'table' => 'report_of_physical_count_ppe',
                'type' => 'rpcppe',
                'label' => 'RPCPPE',
                'number_field' => 'rpcppe_no',
                'color' => 'cyan'
            ]
        ];

        foreach ($mappings as $m) {
            $doc = $this->db->table($m['table'])
                ->where('request_id', $requestId)
                ->get()
                ->getRowArray();

            if ($doc) {
                $documents[] = [
                    'type' => $m['type'],
                    'label' => $m['label'],
                    'number' => $doc[$m['number_field']],
                    'color' => $m['color'],
                    'exists' => true,
                    'id' => $doc['id']
                ];
            }
        }

        return $documents;
    }

    /**
     * Count all related documents for a receipt
     */
    public function countDocuments($requestId)
    {
        $count = 0;
        $tables = [
            'purchase_requests',
            'inspection_acceptance_reports',
            'inventory_custodian_slips',
            'report_of_supplies_materials_issued',
            'property_acknowledgement_receipts',
            'report_of_semi_expendable_property_issued',
            'report_of_physical_count_inventory',
            'report_of_physical_count_ppe'
        ];

        foreach ($tables as $table) {
            $count += $this->db->table($table)
                ->where('request_id', $requestId)
                ->countAllResults();
        }

        return $count;
    }

    /**
     * Acknowledge budget receipt with status update
     */
    public function acknowledgeBudgetReceipt($requestId, $acknowledgedBy, $notes = null)
    {
        $this->db->transStart();

        try {
            // Update status
            $this->update($requestId, [
                'status' => 'Received_by_Budget'
            ]);

            // Log status change
            $this->db->table('request_status_history')->insert([
                'request_id' => $requestId,
                'old_status' => 'Sent_to_Budget',
                'new_status' => 'Received_by_Budget',
                'changed_by' => $acknowledgedBy,
                'changed_at' => date('Y-m-d H:i:s'),
                'remarks' => 'Receipt acknowledged' . ($notes ? ': ' . $notes : '')
            ]);

            $this->db->transComplete();
            return $this->db->transStatus();
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to acknowledge budget receipt: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Archive budget receipt
     */
    public function archiveBudgetReceipt($requestId, $archivedBy)
    {
        $this->db->transStart();

        try {
            // Update status
            $this->update($requestId, [
                'status' => 'Completed',
                'archived_by' => $archivedBy,
                'archived_at' => date('Y-m-d H:i:s')
            ]);

            // Log status change
            $this->db->table('request_status_history')->insert([
                'request_id' => $requestId,
                'old_status' => null,
                'new_status' => 'Completed',
                'changed_by' => $archivedBy,
                'changed_at' => date('Y-m-d H:i:s'),
                'remarks' => 'Receipt archived'
            ]);

            $this->db->transComplete();
            return $this->db->transStatus();
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to archive budget receipt: ' . $e->getMessage());
            return false;
        }
    }
}