<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * SPMU-specific query model
 * Handles complex queries for SPMU (Supply and Property Management Unit) operations
 */
class SpmuModel extends Model
{
    protected $table = 'requests';
    protected $primaryKey = 'id';
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    /**
     * Get inspected items forwarded to SPMU with document status
     */
    public function getInspectedItems($statuses = ['IAR_Completed'])
    {
        return $this->db->table('requests r')
            ->select('r.id, r.ris_number, r.office_id, r.fund_cluster, r.purpose, r.status, r.created_at, r.updated_at,
                o.name as office_name,
                MAX(u.full_name) as inspector_name,
                MAX(i.inspection_date) as inspection_date,
                MAX(i.remarks) as inspector_notes,
                COUNT(CASE WHEN ri.item_condition IN ("Good", "Acceptable") THEN 1 END) as good_items_count,
                COUNT(CASE WHEN ri.item_condition IN ("Damaged", "Defective", "Incomplete", "Missing") THEN 1 END) as defective_items_count,
                GROUP_CONCAT(DISTINCT s.id) as scar_id,
                GROUP_CONCAT(DISTINCT ics.id) as ics_id,
                GROUP_CONCAT(DISTINCT par.id) as par_id,
                IF(COUNT(DISTINCT s.id) > 0, 1, 0) as scar_issued,
                IF(COUNT(DISTINCT ics.id) > 0, 1, 0) as ics_issued,
                IF(COUNT(DISTINCT rsepi.id) > 0, 1, 0) as rsepi_issued,
                IF(COUNT(DISTINCT par.id) > 0, 1, 0) as par_issued')
            ->join('offices o', 'r.office_id = o.id', 'left')
            ->join('inspections i', 'r.id = i.request_id', 'left')
            ->join('users u', 'i.inspector_id = u.id', 'left')
            ->join('request_items ri', 'r.id = ri.request_id', 'left')
            ->join('scars s', 'r.id = s.request_id', 'left')
            ->join('inventory_custodian_slips ics', 'r.id = ics.request_id', 'left')
            ->join('rsepi', 'r.id = rsepi.request_id', 'left')
            ->join('property_acknowledgement_receipts par', 'r.id = par.request_id', 'left')
            ->whereIn('r.status', $statuses)
            ->groupBy('r.id, r.ris_number, r.office_id, r.fund_cluster, r.purpose, r.status, r.created_at, r.updated_at, o.name')
            ->orderBy('r.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get inspection details with IAR information for SPMU
     */
    public function getInspectionDetails($requestId)
    {
        return $this->db->table('requests r')
            ->select('r.*, 
                o.name as office_name,
                fc.description as fund_cluster_name,
                u.full_name as inspector_name,
                ins.inspection_date,
                iar.date_received as delivery_date,
                iar.supplier_name,
                iar.iar_number as delivery_receipt_no,
                iar.inspection_status as overall_condition,
                ins.remarks as inspector_notes,
                pr.pr_number')
            ->join('offices o', 'r.office_id = o.id', 'left')
            ->join('fund_clusters fc', 'r.fund_cluster = fc.code', 'left')
            ->join('purchase_requests pr', 'r.id = pr.request_id', 'left')
            ->join('inspection_acceptance iar', 'pr.id = iar.pr_id', 'left')
            ->join('inspections ins', 'r.id = ins.request_id', 'left')
            ->join('users u', 'COALESCE(iar.inspected_by, ins.inspector_id) = u.id', 'left')
            ->where('r.id', $requestId)
            ->get()
            ->getRowArray();
    }

    /**
     * Get inspection items with their conditions
     */
    public function getInspectionItems($requestId)
    {
        return $this->db->table('request_items ri')
            ->select('ri.*, 
                ri.item_condition as condition,
                ri.inspection_remarks,
                ri.quantity_delivered,
                ri.quantity_accepted,
                COALESCE(ri.actual_unit_cost, ri.estimated_unit_cost) as unit_cost')
            ->where('ri.request_id', $requestId)
            ->get()
            ->getResultArray();
    }

    /**
     * Get requests ready for final issuance with document counts
     */
    public function getReadyForIssuance($statuses = ['Documents_Issued', 'Items_Issued'])
    {
        return $this->db->table('requests r')
            ->select('r.id, r.ris_number, r.status, r.created_at, r.office_id, 
                      o.name as office_name,
                      u.full_name as requested_by_name,
                      (SELECT COUNT(*) FROM purchase_requests WHERE request_id = r.id) as has_pr,
                      (SELECT COUNT(*) FROM inspection_acceptance_reports WHERE request_id = r.id) as has_iar,
                      (SELECT COUNT(*) FROM inventory_custodian_slips WHERE request_id = r.id) as has_ics,
                      (SELECT COUNT(*) FROM report_of_supplies_materials_issued WHERE request_id = r.id) as has_rsmi,
                      (SELECT COUNT(*) FROM property_acknowledgement_receipts WHERE request_id = r.id) as has_par,
                      (SELECT COUNT(*) FROM report_of_semi_expendable_property_issued WHERE request_id = r.id) as has_rsepi,
                      (SELECT COUNT(*) FROM report_of_physical_count_inventory WHERE request_id = r.id) as has_rpci,
                      (SELECT COUNT(*) FROM report_of_physical_count_ppe WHERE request_id = r.id) as has_rpcppe')
            ->join('offices o', 'o.id = r.office_id', 'left')
            ->join('users u', 'u.id = r.user_id', 'left')
            ->whereIn('r.status', $statuses)
            ->orderBy('r.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get request with all related documents
     */
    public function getRequestWithAllDocuments($requestId)
    {
        $request = $this->db->table('requests r')
            ->select('r.*, o.name as office_name')
            ->join('offices o', 'o.id = r.office_id', 'left')
            ->where('r.id', $requestId)
            ->get()
            ->getRowArray();

        if (!$request) {
            return null;
        }

        // Get items
        $request['items'] = $this->db->table('request_items')
            ->where('request_id', $requestId)
            ->get()
            ->getResultArray();

        // Get all document types
        $documentTables = [
            'pr' => 'purchase_requests',
            'iar' => 'inspection_acceptance_reports',
            'ics' => 'inventory_custodian_slips',
            'rsmi' => 'report_of_supplies_materials_issued',
            'par' => 'property_acknowledgement_receipts',
            'rsepi' => 'report_of_semi_expendable_property_issued',
            'rpci' => 'report_of_physical_count_inventory',
            'rpcppe' => 'report_of_physical_count_ppe'
        ];

        $documents = ['ris' => true];
        foreach ($documentTables as $key => $table) {
            $doc = $this->db->table($table)
                ->where('request_id', $requestId)
                ->get()
                ->getRowArray();
            $documents[$key] = $doc ?: null;
        }

        $request['documents'] = $documents;

        // Get additional uploaded documents
        $request['additional_documents'] = $this->db->table('ris_requirements')
            ->where('request_id', $requestId)
            ->get()
            ->getResultArray();

        return $request;
    }

    /**
     * Process and issue documents (SCAR, ICS, RSEPI, PAR) in a transaction
     */
    public function processAndIssueDocuments($requestId, $data, $items, $processedBy)
    {
        $this->db->transStart();

        try {
            $results = [
                'scar_id' => null,
                'ics_id' => null,
                'rsepi_id' => null,
                'par_id' => null
            ];

            // Always fetch request row for status and user info
            $requestRow = $this->db->table('requests')->where('id', $requestId)->get()->getRowArray();
            $isFinalIssuance = in_array($requestRow['status'], ['Documents_Issued', 'Items_Issued', 'Sent_to_Budget', 'Completed']);

            // Create SCAR for defective items
            if (!empty($data->scar) && !$isFinalIssuance) {
                $scarData = [
                    'request_id' => $requestId,
                    'scar_number' => $data->scar->scar_number,
                    'scar_date' => $data->scar->issue_date,
                    'issue_description' => $data->scar->action_required,
                    'created_by' => $processedBy,
                    'resolved' => false
                ];
                $this->db->table('scars')->insert($scarData);
                if ($this->db->error()['code']) {
                    log_message('error', 'SCAR insert error: ' . json_encode($this->db->error()) . ' | Query: ' . $this->db->getLastQuery());
                }
                $scarId = $this->db->insertID();
                $results['scar_id'] = $scarId;
                // Add SCAR items
                $scarItems = array_filter($items, fn($item) => (isset($item->document_type) && $item->document_type === 'SCAR'));
                foreach ($scarItems as $item) {
                    $this->db->table('scar_items')->insert([
                        'scar_id' => $scarId,
                        'item_id' => $item->id,
                        'description' => $item->description ?? '',
                        'issue_type' => $item->condition ?? 'Defective',
                        'issue_detail' => $item->processing_remarks ?? '',
                        'action_required' => isset($data->scar->action_required) ? $data->scar->action_required : 'For replacement'
                    ]);
                    if ($this->db->error()['code']) {
                        log_message('error', 'SCAR item insert error: ' . json_encode($this->db->error()) . ' | Query: ' . $this->db->getLastQuery());
                    }
                }
            }

            // Create ICS for accountable items
            if (!empty($data->ics)) {
                $endUserName = isset($userRow) ? $userRow['full_name'] : ($requestRow['user_id'] ?? '');
                $icsData = [
                    'request_id' => $requestId,
                    'office_id' => $data->office_id,
                    'ics_number' => $data->ics->ics_no,
                    'ics_date' => $data->ics->date,
                    'custodian_name' => $endUserName,
                    'custodian_position' => isset($data->ics->entity_name) ? $data->ics->entity_name : null,
                    'status' => 'issued'
                ];
                $this->db->table('inventory_custodian_slips')->insert($icsData);
                if ($this->db->error()['code']) {
                    log_message('error', 'ICS insert error: ' . json_encode($this->db->error()) . ' | Query: ' . $this->db->getLastQuery());
                }
                $icsId = $this->db->insertID();
                $results['ics_id'] = $icsId;
                // Add ICS items
                $icsItems = array_filter($items, fn($item) => ($item->document_type ?? '') === 'ICS');
                foreach ($icsItems as $item) {
                    $propertyNumber = 'ICS-' . str_pad($icsId, 6, '0', STR_PAD_LEFT) . '-' . $item->id;
                    $this->db->table('ics_items')->insert([
                        'ics_id' => $icsId,
                        'item_id' => $item->id,
                        'quantity' => $item->quantity,
                        'unit' => $item->unit ?? '',
                        'description' => $item->description ?? '',
                        'property_number' => $propertyNumber,
                        'unit_cost' => $item->unit_cost,
                        'total_cost' => $item->quantity * $item->unit_cost,
                        'estimated_useful_life' => 3
                    ]);
                    if ($this->db->error()['code']) {
                        log_message('error', 'ICS item insert error: ' . json_encode($this->db->error()) . ' | Query: ' . $this->db->getLastQuery());
                    }
                }

                // Create RSEPI only if ICS was created and NOT for PAR, and not final issuance
                if (!empty($data->rsepi) && empty($data->par) && !$isFinalIssuance) {
                    $rsepiData = [
                        'request_id' => $requestId,
                        'rsepi_number' => $data->rsepi->serial_no,
                        'issue_date' => $data->rsepi->date,
                        'issued_to' => $data->rsepi->entity_name ?? $data->ics->entity_name,
                        'status' => 'issued'
                    ];
                    $this->db->table('rsepi')->insert($rsepiData);
                    if ($this->db->error()['code']) {
                        log_message('error', 'RSEPI insert error: ' . json_encode($this->db->error()) . ' | Query: ' . $this->db->getLastQuery());
                    }
                    $rsepiId = $this->db->insertID();
                    $results['rsepi_id'] = $rsepiId;
                    // Add RSEPI items
                    foreach ($icsItems as $item) {
                        $propertyNumber = 'RSEPI-' . str_pad($rsepiId, 6, '0', STR_PAD_LEFT) . '-' . $item->id;
                        $this->db->table('rsepi_items')->insert([
                            'rsepi_id' => $rsepiId,
                            'item_id' => $item->id,
                            'description' => $item->description ?? '',
                            'property_number' => $propertyNumber,
                            'quantity' => $item->quantity,
                            'unit' => $item->unit ?? '',
                            'unit_cost' => $item->unit_cost,
                            'total_cost' => $item->quantity * $item->unit_cost
                        ]);
                        if ($this->db->error()['code']) {
                            log_message('error', 'RSEPI item insert error: ' . json_encode($this->db->error()) . ' | Query: ' . $this->db->getLastQuery());
                        }
                    }
                }
            }

            // Create PAR for property/equipment items
            if (!empty($data->par)) {
                $parData = [
                    'request_id' => $requestId,
                    'office_id' => $data->office_id,
                    'par_number' => $data->par->par_no,
                    'location' => $data->par->location,
                    'par_date' => $data->par->date,
                    'received_by' => $data->par->accountable_person,
                    'issued_by' => $data->par->issued_by,
                    'issued_by_position' => $data->par->issued_by_position,
                    'status' => 'issued'
                ];
                
                $this->db->table('property_acknowledgement_receipts')->insert($parData);
                if ($this->db->error()['code']) {
                    log_message('error', 'PAR insert error: ' . json_encode($this->db->error()) . ' | Query: ' . $this->db->getLastQuery());
                }
                $parId = $this->db->insertID();
                $results['par_id'] = $parId;
                
                // Add PAR items
                $parItems = array_filter($items, fn($item) => ($item->document_type ?? '') === 'PAR');
                foreach ($parItems as $item) {
                    $propertyNumber = 'PAR-' . str_pad($parId, 6, '0', STR_PAD_LEFT) . '-' . $item->id;
                    $this->db->table('par_items')->insert([
                        'par_id' => $parId,
                        'item_id' => $item->id,
                        'quantity' => $item->quantity,
                        'unit' => $item->unit ?? '',
                        'description' => $item->description ?? '',
                        'property_number' => $propertyNumber,
                        'date_acquired' => $data->par->date,
                        'unit_cost' => $item->unit_cost,
                        'total_cost' => $item->quantity * $item->unit_cost
                    ]);
                    if ($this->db->error()['code']) {
                        log_message('error', 'PAR item insert error: ' . json_encode($this->db->error()) . ' | Query: ' . $this->db->getLastQuery());
                    }
                }
            }

            // Update request status
            $this->db->table('requests')->where('id', $requestId)->update([
                'status' => 'Documents_Issued',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            // Log processing activity
            $docsIssued = [];
            if ($results['scar_id']) $docsIssued[] = 'SCAR';
            if ($results['ics_id']) $docsIssued[] = 'ICS';
            if ($results['rsepi_id']) $docsIssued[] = 'RSEPI';
            if ($results['par_id']) $docsIssued[] = 'PAR';

            $this->db->table('request_status_history')->insert([
                'request_id' => $requestId,
                'old_status' => 'Forwarded_to_SPMU',
                'new_status' => 'Documents_Issued',
                'changed_by' => $processedBy,
                'remarks' => 'SPMU Head processed items and issued documents: ' . implode(', ', $docsIssued)
            ]);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return false;
            }

            return $results;
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to process and issue documents: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update request status with history logging
     */
    public function updateStatusWithHistory($requestId, $newStatus, $oldStatus, $changedBy, $remarks = null)
    {
        $this->db->transStart();

        try {
            $this->db->table('requests')->where('id', $requestId)->update([
                'status' => $newStatus,
                'issued_by' => $changedBy,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            $this->db->table('request_status_history')->insert([
                'request_id' => $requestId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changed_by' => $changedBy,
                'changed_at' => date('Y-m-d H:i:s'),
                'remarks' => $remarks
            ]);

            $this->db->transComplete();
            return $this->db->transStatus();
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Failed to update request status: ' . $e->getMessage());
            return false;
        }
    }
}
