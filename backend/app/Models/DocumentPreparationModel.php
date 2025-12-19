<?php

namespace App\Models;

use CodeIgniter\Model;

class DocumentPreparationModel extends Model
{
    protected $table = 'requests';
    protected $primaryKey = 'id';
    protected $allowedFields = ['status', 'updated_at'];
    protected $useTimestamps = true;

    /**
     * Get requests ready for document preparation
     * 
     * @param array $statuses Array of status strings to filter by
     * @return array List of requests with document preparation info
     */
    public function getReadyRequests(array $statuses)
    {
        $builder = $this->db->table('requests r');
        $builder->select('r.id, r.ris_number, r.office_id, r.fund_cluster, r.status, 
                          r.created_at, r.updated_at,
                          o.name as office_name,
                          pr.id as pr_id, pr.pr_number, pr.canvassed_total_cost as canvassed_total,
                          rsmi.id as rsmi_id, rsmi.status as rsmi_status,
                          rpci.id as rpci_id,
                          u.id as requestor_id, u.full_name as requestor_name, u.role as requestor_role, u.email as requestor_email')
                ->join('offices o', 'o.id = r.office_id', 'left')
                ->join('users u', 'u.id = r.user_id', 'left')
                ->join('purchase_requests pr', 'pr.request_id = r.id', 'left')
                ->join('rsmi', 'rsmi.request_id = r.id', 'left')
                ->join('rpcis rpci', 'rpci.request_id = r.id', 'left')
                ->whereIn('r.status', $statuses)
                ->orderBy('r.created_at', 'DESC');

        $requests = $builder->get()->getResultArray();

        // Add document preparation flags and requestor info
        foreach ($requests as &$request) {
            $request['rsmi_prepared'] = !empty($request['rsmi_id']);
            $request['rpci_prepared'] = !empty($request['rpci_id']);
            $request['requestor'] = [
                'id' => $request['requestor_id'],
                'full_name' => $request['requestor_name'],
                'role' => $request['requestor_role'],
                'email' => $request['requestor_email']
            ]; 
            unset($request['requestor_id'], $request['requestor_name'], $request['requestor_role'], $request['requestor_email']);
        }

        return $requests;
    }

    /**
     * Prepare RSMI and RPCI documents with transaction
     * 
     * @param array $data Document preparation data with request_id, rsmi, rpci, items
     * @return array Result with rsmi_id and rpci_id
     * @throws \Exception On transaction failure
     */
    public function prepareDocuments(array $data)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Create RSMI record
            $rsmiData = [
                'request_id' => $data['request_id'],
                'rsmi_no' => $data['rsmi']['rsmi_no'],
                'office_id' => $data['rsmi']['office_id'] ?? null,
                'fund_cluster_id' => $data['rsmi']['fund_cluster_id'] ?? null,
                'date' => $data['rsmi']['date'],
                'issued_by' => $data['rsmi']['issued_by'] ?? null,
                'issued_by_name' => $data['rsmi']['issued_by_name'],
                'issued_by_position' => $data['rsmi']['issued_by_position'] ?? null,
                'received_by_name' => $data['rsmi']['received_by_name'] ?? null,
                'status' => 'draft'
            ];

            $rsmiModel = new \App\Models\RsmiModel();
            $rsmiId = $rsmiModel->insert($rsmiData);

            if (!$rsmiId) {
                throw new \Exception('Failed to create RSMI record');
            }

            // Insert RSMI items
            if (!empty($data['items'])) {
                foreach ($data['items'] as $item) {
                    $rsmiItemData = [
                        'rsmi_id' => $rsmiId,
                        'item_id' => $item['item_id'] ?? $item['id'],
                        'quantity' => $item['quantity'],
                        'unit' => $item['unit'],
                        'description' => $item['description'],
                        'remarks' => $item['remarks'] ?? null
                    ];

                    $db->table('rsmi_items')->insert($rsmiItemData);
                }
            }

            // Create RPCI record
            $rpciData = [
                'request_id' => $data['request_id'],
                'rpci_no' => $data['rpci']['rpci_no'] ?? null,
                'fund_cluster' => $data['rpci']['fund_cluster'] ?? null,
                'date' => $data['rpci']['date'] ?? date('Y-m-d'),
                'status' => 'draft'
            ];

            $rpciModel = new \App\Models\RpcisModel();
            $rpciId = $rpciModel->insert($rpciData);

            if (!$rpciId) {
                throw new \Exception('Failed to create RPCI record');
            }

            // Insert RPCI items
            if (!empty($data['items'])) {
                foreach ($data['items'] as $item) {
                    $quantity = intval($item['quantity'] ?? 0);
                    $unitCost = floatval($item['unit_cost'] ?? 0);
                    $balancePerCard = intval($item['balance_per_card'] ?? 0);
                    $onHandCount = intval($item['on_hand_per_count'] ?? 0);
                    $shortageOverageQty = intval($item['shortage_overage_qty'] ?? 0);

                    $rpciItemData = [
                        'rpci_id' => $rpciId,
                        'item_id' => $item['item_id'] ?? $item['id'],
                        'quantity' => $quantity,
                        'unit' => $item['unit'],
                        'description' => $item['description'],
                        'unit_cost' => $unitCost,
                        'total_cost' => $quantity * $unitCost,
                        'balance_per_card' => $balancePerCard,
                        'on_hand_per_count' => $onHandCount,
                        'shortage_overage_qty' => $shortageOverageQty,
                        'remarks' => $item['remarks'] ?? null
                    ];

                    $db->table('rpci_items')->insert($rpciItemData);
                }
            }

            // Update request status to For_Inspection
            $requestModel = new \App\Models\RequestModel();
            $requestModel->update($data['request_id'], [
                'status' => 'For_Inspection',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            // Complete transaction
            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            return [
                'success' => true,
                'rsmi_id' => $rsmiId,
                'rpci_id' => $rpciId
            ];

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Prepare documents transaction error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Check if RSMI and RPCI documents exist for a request
     * 
     * @param int $requestId
     * @return array Array with rsmi_exists and rpci_exists booleans
     */
    public function checkExistingDocuments(int $requestId): array
    {
        $db = \Config\Database::connect();
        
        $rsmiExists = $db->table('rsmi')
            ->where('request_id', $requestId)
            ->countAllResults() > 0;

        $rpciExists = $db->table('rpcis')
            ->where('request_id', $requestId)
            ->countAllResults() > 0;

        return [
            'rsmi_exists' => $rsmiExists,
            'rpci_exists' => $rpciExists,
            'both_prepared' => $rsmiExists && $rpciExists
        ];
    }
}
