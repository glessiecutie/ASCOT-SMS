<?php

namespace App\Models;

use CodeIgniter\Model;

class InspectorModel extends Model
{
    protected $table = 'inspections';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'request_id', 'inspection_number', 'inspection_date', 'delivery_date',
        'supplier_name', 'invoice_number', 'delivery_receipt', 'overall_condition',
        'inspector_notes', 'inspected_by', 'inspector_name', 'inspector_id',
        'forwarded_to_spmu', 'forwarded_at', 'remarks', 'status'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Get delivered items ready for inspection
     * 
     * @param array $statuses Array of status strings to filter by
     * @return array List of requests with inspection info
     */
    public function getDeliveredItems(array $statuses)
    {
        $builder = $this->db->table('requests r');
        $builder->select('r.id, r.ris_number, r.office_id, r.fund_cluster, r.status, 
                          r.created_at, r.updated_at,
                          o.name as office_name,
                          pr.id as pr_id, pr.pr_number, pr.canvassed_total_cost as canvassed_total,
                          rsmi.id as rsmi_id,
                          rpci.id as rpci_id,
                          ia.id as iar_id,
                          insp.id as inspection_id, insp.inspection_date, insp.remarks as inspection_remarks,
                          u.id as requestor_id, u.full_name as requestor_name, u.role as requestor_role, u.email as requestor_email')
                ->join('offices o', 'o.id = r.office_id', 'left')
                ->join('users u', 'u.id = r.user_id', 'left')
                ->join('purchase_requests pr', 'pr.request_id = r.id', 'left')
                ->join('rsmi', 'rsmi.request_id = r.id', 'left')
                ->join('rpcis rpci', 'rpci.request_id = r.id', 'left')
                ->join('inspection_acceptance ia', 'ia.pr_id = pr.id', 'left')
                ->join('inspections insp', 'insp.request_id = r.id', 'left')
                ->whereIn('r.status', $statuses)
                ->orderBy('r.created_at', 'DESC');

        $items = $builder->get()->getResultArray();

        // Add inspection status flags and requestor info
        foreach ($items as &$item) {
            $item['inspection_completed'] = !empty($item['inspection_id']);
            $item['requestor'] = [
                'id' => $item['requestor_id'],
                'full_name' => $item['requestor_name'],
                'role' => $item['requestor_role'],
                'email' => $item['requestor_email']
            ]; 
            unset($item['requestor_id'], $item['requestor_name'], $item['requestor_role'], $item['requestor_email']);
        }

        return $items;
    }

    /**
     * Complete inspection with transaction
     * Creates inspection record, updates items, creates IAR
     * 
     * @param array $data Inspection data including request_id, inspection details, items
     * @return array Result with success status and inspection_id
     * @throws \Exception On transaction failure
     */
    public function completeInspection(array $data)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Ensure inspections table exists
            $this->ensureInspectionsTable();

            // Create inspection record
            $inspectionData = [
                'request_id' => $data['request_id'],
                'inspection_number' => $data['inspection']['inspection_number'] ?? null,
                'inspection_date' => $data['inspection']['inspection_date'] ?? date('Y-m-d'),
                'inspector_id' => $data['inspection']['inspector_id'] ?? null,
                'inspector_name' => $data['inspection']['inspector_name'] ?? null,
                'remarks' => $data['inspection']['remarks'] ?? $data['inspection']['inspector_notes'] ?? null,
                'status' => 'completed'
            ];

            $this->insert($inspectionData);
            $inspectionId = $this->getInsertID();

            if (!$inspectionId) {
                throw new \Exception('Failed to create inspection record');
            }

            // Update request items with inspection data
            if (!empty($data['items'])) {
                $itemModel = new \App\Models\RequestItemModel();
                foreach ($data['items'] as $item) {
                    if (isset($item['id'])) {
                        $itemModel->update($item['id'], [
                            'quantity_delivered' => $item['quantity_delivered'],
                            'quantity_accepted' => $item['quantity_accepted'],
                            'item_condition' => $item['condition'],
                            'inspection_remarks' => $item['inspection_remarks'] ?? null
                        ]);
                    }
                }
            }

            // Get PR to create IAR
            $pr = $db->table('purchase_requests')
                ->where('request_id', $data['request_id'])
                ->get()
                ->getRowArray();
            
            if ($pr) {
                // Generate IAR number
                $iarNumber = 'IAR-' . date('Y') . '-' . str_pad($data['request_id'], 4, '0', STR_PAD_LEFT);

                // Create IAR record (only columns that exist)
                $iarData = [
                    'pr_id' => $pr['id'],
                    'iar_number' => $iarNumber,
                    'supplier_name' => $data['inspection']['supplier_name'] ?? '',
                    'date_received' => $data['inspection']['inspection_date'] ?? date('Y-m-d'),
                    'inspection_status' => 'Accepted',
                    'inspected_by' => $data['inspection']['inspected_by'] ?? null,
                    // accepted_by, sub_inspector, rejection_reason, rejected_by, rejected_at, deleted_at, deleted_by are optional and not set here
                ];

                $db->table('inspection_acceptance')->insert($iarData);
                $iarId = $db->insertID();

                if (!$iarId) {
                    throw new \Exception('Failed to create IAR record');
                }

                // Insert IAR items
                if (!empty($data['items'])) {
                    foreach ($data['items'] as $item) {
                        $db->table('inspection_items')->insert([
                            'inspection_acceptance_id' => $iarId,
                            'item_id' => $item['id'],
                            'description' => $item['description'] ?? '',
                            'unit' => $item['unit'] ?? '',
                            'quantity_ordered' => $item['quantity_ordered'] ?? 0,
                            'quantity_delivered' => $item['quantity_delivered'] ?? 0,
                            'quantity_accepted' => $item['quantity_accepted'] ?? 0,
                            'acceptance_status' => $item['condition'] ?? 'Accepted',
                            'condition' => $item['condition'] ?? '',
                            'remarks' => $item['inspection_remarks'] ?? ''
                        ]);
                    }
                }
            }

            // Update request status to Inspected after inspection
            $db->table('requests')
                ->where('id', $data['request_id'])
                ->update([
                    'status' => 'Inspected',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            // Complete transaction
            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            return [
                'success' => true,
                'inspection_id' => $inspectionId
            ];

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Complete inspection transaction error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Check if inspection exists for a request
     * 
     * @param int $requestId
     * @return bool
     */
    public function inspectionExists(int $requestId): bool
    {
        $this->ensureInspectionsTable();
        
        return $this->where('request_id', $requestId)
                    ->countAllResults() > 0;
    }

    /**
     * Update request status to IAR_Completed when forwarding to SPMU
     * 
     * @param int $requestId
     * @return bool
     */
    public function forwardToSpmu(int $requestId): bool
    {
        $db = \Config\Database::connect();
        
        $db->table('requests')
            ->where('id', $requestId)
            ->update([
                'status' => 'IAR_Completed',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

        return $db->affectedRows() > 0;
    }

    /**
     * Ensure inspections table exists and has required columns
     * Also ensures request_items table has inspection-related columns
     * 
     * @return void
     */
    public function ensureInspectionsTable()
    {
        $db = \Config\Database::connect();
        
        if (!$db->tableExists('inspections')) {
            $forge = \Config\Database::forge();
            
            $fields = [
                'id' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                    'auto_increment' => true
                ],
                'request_id' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true
                ],
                'inspection_date' => [
                    'type' => 'DATE',
                    'null' => false
                ],
                'delivery_date' => [
                    'type' => 'DATE',
                    'null' => true
                ],
                'supplier_name' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true
                ],
                'invoice_number' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                    'null' => true
                ],
                'delivery_receipt' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                    'null' => true
                ],
                'overall_condition' => [
                    'type' => 'VARCHAR',
                    'constraint' => 50,
                    'null' => false
                ],
                'inspector_notes' => [
                    'type' => 'TEXT',
                    'null' => true
                ],
                'inspected_by' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                    'null' => true
                ],
                'inspector_name' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true
                ],
                'forwarded_to_spmu' => [
                    'type' => 'TINYINT',
                    'constraint' => 1,
                    'default' => 0
                ],
                'forwarded_at' => [
                    'type' => 'DATETIME',
                    'null' => true
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => false
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => false
                ]
            ];

            $forge->addField($fields);
            $forge->addKey('id', true);
            $forge->addKey('request_id');
            $forge->addForeignKey('request_id', 'requests', 'id', 'CASCADE', 'CASCADE');
            $forge->createTable('inspections', true);
        }

        // Also ensure request_items has inspection columns
        if ($db->tableExists('request_items')) {
            $fields = $db->getFieldNames('request_items');
            $forge = \Config\Database::forge();
            
            if (!in_array('quantity_delivered', $fields)) {
                $forge->addColumn('request_items', [
                    'quantity_delivered' => [
                        'type' => 'INT',
                        'constraint' => 11,
                        'null' => true,
                        'after' => 'quantity_issued'
                    ]
                ]);
            }

            if (!in_array('quantity_accepted', $fields)) {
                $forge->addColumn('request_items', [
                    'quantity_accepted' => [
                        'type' => 'INT',
                        'constraint' => 11,
                        'null' => true,
                        'after' => 'quantity_delivered'
                    ]
                ]);
            }

            if (!in_array('item_condition', $fields)) {
                $forge->addColumn('request_items', [
                    'item_condition' => [
                        'type' => 'VARCHAR',
                        'constraint' => 50,
                        'null' => true,
                        'after' => 'quantity_accepted'
                    ]
                ]);
            }

            if (!in_array('inspection_remarks', $fields)) {
                $forge->addColumn('request_items', [
                    'inspection_remarks' => [
                        'type' => 'TEXT',
                        'null' => true,
                        'after' => 'item_condition'
                    ]
                ]);
            }
        }
    }
}
