<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class InspectorController extends ResourceController
{
    protected $format = 'json';
    protected $inspectorModel;

    public function __construct()
    {
        $this->inspectorModel = new \App\Models\InspectorModel();
    }

    /**
     * Get delivered items ready for inspection
     * GET /inspector/delivered-items
     */
    public function getDeliveredItems()
    {
        try {
            $status = $this->request->getGet('status') ?? 'For_Inspection';
            $statuses = array_map('trim', explode(',', $status));

            $items = $this->inspectorModel->getDeliveredItems($statuses);

            return $this->respond($items);

        } catch (\Exception $e) {
            log_message('error', 'Get delivered items error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Complete inspection
     * POST /inspector/complete-inspection
     */
    public function completeInspection()
    {
        try {
            $data = $this->request->getJSON(true);

            // Validate required fields
            if (empty($data['request_id'])) {
                return $this->fail('Request ID is required', 400);
            }

            if (empty($data['inspection'])) {
                return $this->fail('Inspection data is required', 400);
            }

            $result = $this->inspectorModel->completeInspection($data);

            return $this->respondCreated([
                'message' => 'Inspection completed successfully',
                'inspection_id' => $result['inspection_id']
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Complete inspection error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Forward inspected items to SPMU Head
     * POST /inspector/forward-to-spmu/{id}
     */
    public function forwardToSpmu($requestId = null)
    {
        try {
            // Verify that inspection is completed
            if (!$this->inspectorModel->inspectionExists($requestId)) {
                return $this->fail('Inspection must be completed before forwarding', 400);
            }

            // Update request status to IAR_Completed when forwarding to SPMU
            $this->inspectorModel->forwardToSpmu($requestId);

            return $this->respondCreated([
                'message' => 'Items forwarded to SPMU Head successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Forward to SPMU error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Ensure inspections table exists
     */
    private function ensureInspectionsTable()
    {
        $this->inspectorModel->ensureInspectionsTable();
    }
}
