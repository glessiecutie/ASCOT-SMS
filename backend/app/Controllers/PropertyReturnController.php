<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class PropertyReturnController extends ResourceController
{
    protected $modelName = 'App\Models\PropertyReturnSlipModel';
    protected $format = 'json';

    /**
     * Get all property return slips
     */
    public function index()
    {
        try {
            $model = new \App\Models\PropertyReturnSlipModel();
            $slips = $model->getAllWithOffices();
            
            return $this->respond($slips);
        } catch (\Exception $e) {
            log_message('error', 'Failed to get property return slips: ' . $e->getMessage());
            return $this->fail('Failed to retrieve property return slips', 500);
        }
    }

    /**
     * Get single property return slip
     */
    public function show($id = null)
    {
        try {
            $model = new \App\Models\PropertyReturnSlipModel();
            $slip = $model->getByIdWithDetails($id);
            
            if (!$slip) {
                return $this->failNotFound('Property return slip not found');
            }
            
            return $this->respond($slip);
        } catch (\Exception $e) {
            log_message('error', 'Failed to get property return slip: ' . $e->getMessage());
            return $this->fail('Failed to retrieve property return slip', 500);
        }
    }

    /**
     * Create new property return slip
     */
    public function create()
    {
        try {
            $data = $this->request->getJSON(true);
            
            // Validate required fields
            $validation = \Config\Services::validation();
            $validation->setRules([
                'prs_no' => 'required',
                'date' => 'required',
                'office_id' => 'required|integer',
                'fund_cluster_id' => 'required|integer',
                'place_of_storage' => 'required',
                'purpose' => 'required'
            ]);

            if (!$validation->run($data)) {
                return $this->fail($validation->getErrors());
            }

            // Prepare slip data
            $slipData = [
                'prs_no' => $data['prs_no'],
                'date' => $data['date'],
                'office_id' => $data['office_id'],
                'fund_cluster_id' => $data['fund_cluster_id'],
                'place_of_storage' => $data['place_of_storage'],
                'purpose' => $data['purpose'],
                'purpose_others' => $data['purpose_others'] ?? null,
                'returned_by' => $data['returned_by'] ?? null,
                'returned_date' => $data['returned_date'] ?? null,
                'accepted_by' => $data['accepted_by'] ?? 'SHERYL ROSE F. TECUICO',
                'accepted_date' => $data['accepted_date'] ?? null
            ];

            // Prepare items
            $items = [];
            if (!empty($data['items'])) {
                foreach ($data['items'] as $item) {
                    $items[] = [
                        'inventory_id' => $item['inventory_id'] ?? null,
                        'quantity' => $item['quantity'] ?? 0,
                        'unit' => $item['unit'] ?? null,
                        'description' => $item['description'] ?? null,
                        'property_no' => $item['property_no'] ?? null,
                        'ics_par_no' => $item['ics_par_no'] ?? null,
                        'unit_value' => $item['unit_value'] ?? 0
                    ];
                }
            }

            $model = new \App\Models\PropertyReturnSlipModel();
            $slipId = $model->createWithItems($slipData, $items);

            if (!$slipId) {
                return $this->fail('Failed to create property return slip');
            }

            return $this->respondCreated(['id' => $slipId, 'message' => 'Property return slip created successfully']);

        } catch (\Exception $e) {
            log_message('error', 'Failed to create property return slip: ' . $e->getMessage());
            return $this->fail($e->getMessage());
        }
    }

    /**
     * Preview PRS (temporary)
     */
    public function preview()
    {
        $data = $this->request->getJSON(true);
        
        // Create temporary PRS for preview
        $tempId = 'preview_' . time();
        
        return $this->respond(['id' => $tempId, 'message' => 'Preview ready']);
    }

    /**
     * Update property return slip
     */
    public function update($id = null)
    {
        try {
            $data = $this->request->getJSON(true);
            
            // Update property return slip
            $updateData = array_filter([
                'prs_no' => $data['prs_no'] ?? null,
                'date' => $data['date'] ?? null,
                'office_id' => $data['office_id'] ?? null,
                'fund_cluster_id' => $data['fund_cluster_id'] ?? null,
                'place_of_storage' => $data['place_of_storage'] ?? null,
                'purpose' => $data['purpose'] ?? null,
                'purpose_others' => $data['purpose_others'] ?? null,
                'status' => $data['status'] ?? null
            ], function($value) { return $value !== null; });

            $model = new \App\Models\PropertyReturnSlipModel();
            $result = $model->updateSlip($id, $updateData);

            if (!$result) {
                return $this->fail('Failed to update property return slip');
            }

            return $this->respond(['message' => 'Property return slip updated successfully']);

        } catch (\Exception $e) {
            log_message('error', 'Failed to update property return slip: ' . $e->getMessage());
            return $this->fail($e->getMessage());
        }
    }

    /**
     * Delete property return slip
     */
    public function delete($id = null)
    {
        try {
            $model = new \App\Models\PropertyReturnSlipModel();
            $result = $model->deleteWithItems($id);

            if (!$result) {
                return $this->fail('Failed to delete property return slip');
            }

            return $this->respondDeleted(['message' => 'Property return slip deleted successfully']);

        } catch (\Exception $e) {
            log_message('error', 'Failed to delete property return slip: ' . $e->getMessage());
            return $this->fail($e->getMessage());
        }
    }
}
