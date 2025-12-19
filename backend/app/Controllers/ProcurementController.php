<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\UserModel;
use App\Libraries\EmailService;

class ProcurementController extends ResourceController
{
    protected $modelName = 'App\Models\PurchaseRequestModel';
    protected $format = 'json';

    public function __construct()
    {
        // Transaction management handled locally in methods
    }

    /**
     * Save canvassed supplier prices for a PR
     * POST /procurement/canvass/{id}
     */
    public function canvassPrices($prId = null)
    {
        try {
            // Get request data
            $data = $this->request->getJSON(true);

            // Validate required fields
            if (empty($data['supplier_name'])) {
                return $this->fail('Supplier name is required', 400);
            }

            if (empty($data['items']) || !is_array($data['items'])) {
                return $this->fail('Items are required', 400);
            }

            // Start transaction
            $db = \Config\Database::connect();
            $db->transStart();

            // Check if PR exists and is in correct status
            $prModel = new \App\Models\PurchaseRequestModel();
            $pr = $prModel->find($prId);

            if (!$pr) {
                $db->transRollback();
                return $this->failNotFound('Purchase Request not found');
            }

            if ($pr['status'] !== 'Approved') {
                $db->transRollback();
                return $this->fail('PR is not in approved status', 400);
            }

            // Calculate canvassed total
            $canvassedTotal = 0;
            foreach ($data['items'] as $itemData) {
                if (isset($itemData['actual_unit_cost'])) {
                    // Get quantity from request_items
                    $itemModel = new \App\Models\RequestItemModel();
                    $item = $itemModel->find($itemData['id']);
                    if ($item) {
                        $canvassedTotal += floatval($itemData['actual_unit_cost']) * intval($item['quantity_requested']);
                    }
                }
            }

            // Update PR with supplier information
            $prModel->update($prId, [
                'canvassed_total_cost' => $canvassedTotal,
                'status' => 'Canvassed', // Mark as canvassed
                'remarks' => ($data['remarks'] ?? '') . 
                    "\n[Supplier: " . $data['supplier_name'] . "]" . 
                    (isset($data['quotation_number']) ? "\n[Quotation: " . $data['quotation_number'] . "]" : '') .
                    (isset($data['quotation_date']) ? "\n[Date: " . $data['quotation_date'] . "]" : '')
            ]);

            // Update items with canvassed unit costs
            $itemModel = new \App\Models\RequestItemModel();
            foreach ($data['items'] as $itemData) {
                if (isset($itemData['id']) && isset($itemData['actual_unit_cost'])) {
                    $itemModel->update($itemData['id'], [
                        'canvassed_unit_cost' => $itemData['actual_unit_cost'],
                        'actual_unit_cost' => $itemData['actual_unit_cost']
                    ]);
                }
            }

            // Complete transaction
            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->fail('Failed to save canvassed prices', 500);
            }

            return $this->respondCreated([
                'message' => 'Canvassed prices saved successfully',
                'pr_id' => $prId
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Canvass prices error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Verify canvassed prices and proceed or notify SPMU
     * POST /procurement/verify/{id}
     */
    public function verifyAndProceed($prId = null)
    {
        try {
            // Get request data
            $data = $this->request->getJSON(true);

            // Start transaction
            $db = \Config\Database::connect();
            $db->transStart();

            // Get PR and items
            $prModel = new \App\Models\PurchaseRequestModel();
            $pr = $prModel->find($prId);

            if (!$pr) {
                $db->transRollback();
                return $this->failNotFound('Purchase Request not found');
            }

            // Calculate totals from request_items
            $itemModel = new \App\Models\RequestItemModel();
            $items = $itemModel->where('request_id', $pr['request_id'])->findAll();

            $estimatedTotal = 0;
            $actualTotal = 0;

            foreach ($items as $item) {
                $estimatedTotal += floatval($item['estimated_unit_cost']) * intval($item['quantity_requested']);
                $actualTotal += floatval($item['canvassed_unit_cost'] ?? $item['estimated_unit_cost']) * intval($item['quantity_requested']);
            }

            // Compare costs and determine status
            $newStatus = '';
            $statusMessage = '';

            if ($actualTotal > $estimatedTotal) {
                // Cost exceeded - notify SPMU Head
                $newStatus = 'Declined_Cost_High'; // Set to declined due to high cost
                $statusMessage = 'Cost exceeded - notification sent to SPMU Head';

                // Update RIS status to notify SPMU - keep at VPAA_Signed_to_Procurement for review
                $risModel = new \App\Models\RequestModel();
                $risModel->update($pr['request_id'], [
                    'status' => 'VPAA_Signed_to_Procurement'
                ]);

                // Update PR remarks
                $prModel->update($prId, [
                    'status' => $newStatus,
                    'remarks' => sprintf(
                        'Cost Exceeded: Actual cost (₱%.2f) exceeds estimate (₱%.2f) by ₱%.2f (%.1f%%). SPMU review required.',
                        $actualTotal,
                        $estimatedTotal,
                        $actualTotal - $estimatedTotal,
                        (($actualTotal - $estimatedTotal) / $estimatedTotal * 100)
                    )
                ]);

            } else {
                // Within budget - proceed to awaiting delivery for IAR
                $newStatus = 'Verified';
                $statusMessage = 'Verified - awaiting delivery for IAR';

                $prModel->update($prId, [
                    'status' => $newStatus,
                    'remarks' => sprintf(
                        'Procurement Verified: Actual cost (₱%.2f) is within budget estimate (₱%.2f). Awaiting delivery.',
                        $actualTotal,
                        $estimatedTotal
                    )
                ]);

                // Update RIS to Awaiting_Delivery for IAR creation
                $risModel = new \App\Models\RequestModel();
                $risModel->update($pr['request_id'], [
                    'status' => 'Awaiting_Delivery'
                ]);
            }

            // Complete transaction
            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->fail('Failed to verify PR', 500);
            }

            // Send email notification to requestor
            $risModel = new \App\Models\RequestModel();
            $request = $risModel->find($pr['request_id']);
            
            if ($request) {
                $userModel = new UserModel();
                $requestor = $userModel->find($request['user_id']);
                
                if ($requestor && !empty($requestor['email'])) {
                    $emailService = new EmailService();
                    $emailService->sendProcurementVerifiedNotification(
                        $requestor['email'],
                        $requestor['full_name'],
                        $pr['pr_number'],
                        $request['ris_number'],
                        $newStatus,
                        sprintf('Estimated: ₱%.2f | Actual: ₱%.2f', $estimatedTotal, $actualTotal)
                    );
                }
            }

            return $this->respondCreated([
                'message' => $statusMessage,
                'status' => $newStatus,
                'estimated_total' => $estimatedTotal,
                'actual_total' => $actualTotal,
                'cost_exceeded' => $actualTotal > $estimatedTotal
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Verify PR error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get list of PRs for procurement (approved, canvassed, etc.)
     * GET /procurement/list
     */
    public function listPRs()
    {
        try {
            $status = $this->request->getGet('status') ?? 'Approved';

            // Allow multiple statuses separated by comma
            $statuses = array_map('trim', explode(',', $status));

            $prModel = new \App\Models\PurchaseRequestModel();
            $builder = $prModel->builder();

            $builder->select('purchase_requests.*, offices.name as office_name, requests.status as ris_status')
                    ->join('requests', 'requests.id = purchase_requests.request_id', 'left')
                    ->join('offices', 'offices.id = requests.office_id', 'left');

            if ($status !== 'all') {
                $builder->whereIn('purchase_requests.status', $statuses);
            }

            $builder->orderBy('purchase_requests.created_at', 'DESC');

            $prs = $builder->get()->getResultArray();

            return $this->respond($prs);

        } catch (\Exception $e) {
            log_message('error', 'List PRs error: ' . $e->getMessage());
            return $this->fail('An error occurred: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Helper method to create notifications (placeholder for future implementation)
     */
    private function createNotification($data)
    {
        try {
            // Notification system to be implemented
            log_message('info', 'Notification: ' . $data['title'] . ' - ' . $data['message']);
        } catch (\Exception $e) {
            log_message('error', 'Create notification error: ' . $e->getMessage());
        }
    }
}
