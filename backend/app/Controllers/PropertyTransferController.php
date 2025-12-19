<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class PropertyTransferController extends ResourceController
{
    protected $modelName = 'App\Models\PropertyTransferModel';
    protected $format = 'json';

    /**
     * Get all property transfers
     */
    public function index()
    {
        try {
            $model = new \App\Models\PropertyTransferModel();
            $transfers = $model->getAllWithOffices();
            
            return $this->respond($transfers);
        } catch (\Exception $e) {
            log_message('error', 'Failed to get property transfers: ' . $e->getMessage());
            return $this->fail('Failed to retrieve property transfers', 500);
        }
    }

    /**
     * Get single property transfer
     */
    public function show($id = null)
    {
        try {
            $model = new \App\Models\PropertyTransferModel();
            $transfer = $model->getByIdWithDetails($id);
            
            if (!$transfer) {
                return $this->failNotFound('Property transfer not found');
            }
            
            return $this->respond($transfer);
        } catch (\Exception $e) {
            log_message('error', 'Failed to get property transfer: ' . $e->getMessage());
            return $this->fail('Failed to retrieve property transfer', 500);
        }
    }

    /**
     * Create new property transfer
     */
    public function create()
    {
        try {
            $data = $this->request->getJSON(true);
            
            // Validate required fields
            $validation = \Config\Services::validation();
            $validation->setRules([
                'ptr_no' => 'required',
                'date' => 'required',
                'from_office_id' => 'required|integer',
                'to_office_id' => 'required|integer',
                'fund_cluster_id' => 'required|integer',
                'transfer_type' => 'required',
                'reason' => 'required'
            ]);

            if (!$validation->run($data)) {
                return $this->fail($validation->getErrors());
            }

            // Prepare transfer data
            $transferData = [
                'ptr_no' => $data['ptr_no'],
                'date' => $data['date'],
                'from_office_id' => $data['from_office_id'],
                'to_office_id' => $data['to_office_id'],
                'fund_cluster_id' => $data['fund_cluster_id'],
                'transfer_type' => $data['transfer_type'],
                'transfer_type_others' => $data['transfer_type_others'] ?? null,
                'reason' => $data['reason'],
                'released_by_name' => $data['released_by_name'] ?? null,
                'released_by_position' => $data['released_by_position'] ?? null,
                'released_date' => $data['released_date'] ?? null,
                'received_by_name' => $data['received_by_name'] ?? 'SHERYL ROSE F. TECUICO',
                'received_by_position' => $data['received_by_position'] ?? 'AO I/Acting Supply Officer',
                'received_date' => $data['received_date'] ?? null
            ];

            // Prepare items
            $items = [];
            if (!empty($data['items'])) {
                foreach ($data['items'] as $item) {
                    $items[] = [
                        'inventory_id' => $item['inventory_id'] ?? null,
                        'date_acquired' => $item['date_acquired'] ?? null,
                        'property_no' => $item['property_no'] ?? null,
                        'description' => $item['description'] ?? null,
                        'amount' => $item['amount'] ?? 0,
                        'condition' => $item['condition'] ?? null
                    ];
                }
            }

            $model = new \App\Models\PropertyTransferModel();
            $transferId = $model->createWithItems($transferData, $items);

            if (!$transferId) {
                return $this->fail('Failed to create property transfer');
            }

            return $this->respondCreated(['id' => $transferId, 'message' => 'Property transfer created successfully']);

        } catch (\Exception $e) {
            log_message('error', 'Failed to create property transfer: ' . $e->getMessage());
            return $this->fail($e->getMessage());
        }
    }

    /**
     * Preview PTR (temporary)
     */
    public function preview()
    {
        $data = $this->request->getJSON(true);
        
        // Create temporary PTR for preview
        $tempId = 'preview_' . time();
        
        return $this->respond(['id' => $tempId, 'message' => 'Preview ready']);
    }

    /**
     * Update property transfer
     */
    public function update($id = null)
    {
        try {
            $data = $this->request->getJSON(true);
            
            // Update property transfer
            $updateData = array_filter([
                'ptr_no' => $data['ptr_no'] ?? null,
                'date' => $data['date'] ?? null,
                'from_office_id' => $data['from_office_id'] ?? null,
                'to_office_id' => $data['to_office_id'] ?? null,
                'fund_cluster_id' => $data['fund_cluster_id'] ?? null,
                'transfer_type' => $data['transfer_type'] ?? null,
                'transfer_type_others' => $data['transfer_type_others'] ?? null,
                'reason' => $data['reason'] ?? null,
                'status' => $data['status'] ?? null
            ], function($value) { return $value !== null; });

            $model = new \App\Models\PropertyTransferModel();
            $result = $model->updateTransfer($id, $updateData);

            if (!$result) {
                return $this->fail('Failed to update property transfer');
            }

            return $this->respond(['message' => 'Property transfer updated successfully']);

        } catch (\Exception $e) {
            log_message('error', 'Failed to update property transfer: ' . $e->getMessage());
            return $this->fail($e->getMessage());
        }
    }

    /**
     * Delete property transfer
     */
    public function delete($id = null)
    {
        try {
            $model = new \App\Models\PropertyTransferModel();
            $result = $model->deleteWithItems($id);

            if (!$result) {
                return $this->fail('Failed to delete property transfer');
            }

            return $this->respondDeleted(['message' => 'Property transfer deleted successfully']);

        } catch (\Exception $e) {
            log_message('error', 'Failed to delete property transfer: ' . $e->getMessage());
            return $this->fail($e->getMessage());
        }
    }

    // SPMU approval endpoint
    public function approveBySpmu($id)
    {
        $model = new \App\Models\PropertyTransferRequestsModel();
        $ptr = $model->find($id);
        if (!$ptr) {
            return $this->failNotFound('PTR not found');
        }
        if ($ptr['status'] !== 'Pending') {
            return $this->failValidationErrors(['PTR is not pending SPMU approval']);
        }
        $model->update($id, [
            'status' => 'SPMU_Approved',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->respond(['message' => 'PTR approved by SPMU']);
    }

    // End user approval endpoint
    public function approveByEndUser($id)
    {
        $model = new \App\Models\PropertyTransferRequestsModel();
        $ptr = $model->find($id);
        if (!$ptr) {
            return $this->failNotFound('PTR not found');
        }
        if ($ptr['status'] !== 'SPMU_Approved') {
            return $this->failValidationErrors(['PTR is not pending End User approval']);
        }
        $model->update($id, [
            'status' => 'EndUser_Approved',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        // Transfer item ownership
        $itemModel = new \App\Models\RequestItemModel();
        $itemModel->update($ptr['item_id'], [
            'user_id' => $ptr['to_user_id']
        ]);
        return $this->respond(['message' => 'PTR approved by End User and item transferred']);
    }

    /**
     * List PTR requests filtered by status (for SPMU approval page)
     * GET /property-transfer/requests?status=Pending_SPMU
     */
    public function listRequests()
    {
        $status = $this->request->getGet('status');
        $db = \Config\Database::connect();
        $builder = $db->table('property_transfer_requests ptr')
            ->select('ptr.*, 
                fu.full_name as from_user_name, 
                tu.full_name as to_user_name, 
                i.description as item_description')
            ->join('users fu', 'fu.id = ptr.from_user_id', 'left')
            ->join('users tu', 'tu.id = ptr.to_user_id', 'left')
            ->join('request_items i', 'i.id = ptr.item_id', 'left');
        if ($status) {
            $builder->where('ptr.status', $status);
        }
        $requests = $builder->get()->getResultArray();
        return $this->respond($requests);
    }
}
