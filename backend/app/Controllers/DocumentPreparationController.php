<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class DocumentPreparationController extends ResourceController
{
    protected $format = 'json';
    protected $documentPreparationModel;

    public function __construct()
    {
        $this->documentPreparationModel = new \App\Models\DocumentPreparationModel();
    }

    /**
     * Get requests ready for document preparation (RSMI & RPCI)
     * GET /documents/ready-for-preparation
     */
    public function getReadyRequests()
    {
        try {
            $status = $this->request->getGet('status') ?? 'Awaiting_Delivery';
            $statuses = array_map('trim', explode(',', $status));

            $requests = $this->documentPreparationModel->getReadyRequests($statuses);

            return $this->respond($requests);

        } catch (\Exception $e) {
            log_message('error', 'Get ready requests error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Prepare RSMI and RPCI documents
     * POST /documents/prepare
     */
    public function prepareDocuments()
    {
        try {
            $data = $this->request->getJSON(true);

            // Validate required fields
            if (empty($data['request_id'])) {
                return $this->fail('Request ID is required', 400);
            }

            if (empty($data['rsmi']) || empty($data['rpci'])) {
                return $this->fail('RSMI and RPCI data are required', 400);
            }

            $result = $this->documentPreparationModel->prepareDocuments($data);

            return $this->respondCreated([
                'message' => 'RSMI and RPCI documents prepared successfully',
                'rsmi_id' => $result['rsmi_id'],
                'rpci_id' => $result['rpci_id']
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Prepare documents error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Move request to inspection
     * POST /documents/move-to-inspection/{id}
     */
    public function moveToInspection($requestId = null)
    {
        try {
            // Verify that RSMI and RPCI are prepared
            $documents = $this->documentPreparationModel->checkExistingDocuments($requestId);

            if (!$documents['both_prepared']) {
                return $this->fail('Both RSMI and RPCI must be prepared before moving to inspection', 400);
            }

            // Update request status
            $requestModel = new \App\Models\RequestModel();
            $requestModel->update($requestId, [
                'status' => 'Moved_to_Inspection',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            return $this->respondCreated([
                'message' => 'Request moved to inspection successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Move to inspection error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }
}
