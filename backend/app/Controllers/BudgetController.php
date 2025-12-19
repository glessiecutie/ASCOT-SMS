<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\RequestModel;
use App\Models\BudgetAllocationModel;

class BudgetController extends ResourceController {
        protected $requestModel;

        public function __construct()
        {
            $this->requestModel = new RequestModel();
        }
    // GET /ascotinventory/api/v1/budget/pending
    public function pending() {
        $model = new BudgetAllocationModel();
        // Assuming status field exists, filter for 'Pending' requests
        $pending = $model->where('status', 'Pending')->findAll();
        return $this->respond($pending);
    }

    // POST /ascotinventory/api/v1/budget/approve/{id}
    public function approve($id) {
        $model = new BudgetAllocationModel();
        $allocation = $model->find($id);
        if (!$allocation) {
            return $this->failNotFound('Budget allocation not found.');
        }
        $requestModel = new RequestModel();
        $approverId = $this->request->getVar('approver_id');
        $model->update($id, ['status' => 'Approved']);
        // Also update the requests table for budget approval tracking
        if ($approverId) {
            $allocation = $model->find($id);
            if ($allocation && isset($allocation['ris_number'])) {
                $request = $requestModel->where('ris_number', $allocation['ris_number'])->first();
                if ($request) {
                    $requestModel->update($request['id'], ['budget_approved_by' => $approverId]);
                }
            }
        }
        return $this->respond(['message' => 'Budget allocation approved.', 'id' => $id]);
    }

    // POST /ascotinventory/api/v1/budget/decline/{id}
    public function decline($id) {
        $model = new BudgetAllocationModel();
        $allocation = $model->find($id);
        if (!$allocation) {
            return $this->failNotFound('Budget allocation not found.');
        }
        $model->update($id, ['status' => 'Declined']);
        return $this->respond(['message' => 'Budget allocation declined.', 'id' => $id]);
    }

    // POST /ascotinventory/api/v1/reports/budget/submit/(:num)
    // Step 7: Final Submission to Budget Office
    public function submitToBudget($risId) {
        $requestModel = new RequestModel();
        
        $request = $requestModel->find($risId);

        if (!$request || $request['status'] !== 'Completed') {
            return $this->fail('Request must be fully completed and issued before submission to Budget.', 400);
        }

        $requestModel->update($risId, ['status' => 'Submitted_to_Budget']);
        
        // Log transaction (omitted TransactionModel logic for brevity)

        return $this->respond([
            'message' => 'Transaction Packet successfully submitted to Budget Office for final allocation.',
            'ris_id' => $risId
        ]);
    }

    // GET /ascotinventory/api/v1/budget/list
    public function list() {
        $model = new BudgetAllocationModel();
        $allocations = $model->findAll();
        return $this->respond($allocations);
    }

    // POST /ascotinventory/api/v1/budget/create
    public function create() {
        $json = $this->request->getJSON();
        $model = new BudgetAllocationModel();
        $id = $model->insert([
            'ris_number' => $json->ris_number,
            'amount' => $json->amount,
            'purpose' => $json->purpose
        ]);
        return $this->respondCreated(['message' => 'Budget allocation created.', 'id' => $id]);
    }

    // === BUDGET OFFICE RECEIPT MANAGEMENT ===

    /**
     * Get receipts sent to Budget Office
     */
    public function getReceipts()
    {
        try {
            $status = $this->request->getGet('status') ?? 'Sent_to_Budget';
            
            // Support multiple statuses
            $statuses = explode(',', $status);
            
            $receipts = $this->requestModel->getBudgetReceipts($statuses);

            // Count documents for each receipt
            foreach ($receipts as &$receipt) {
                $receipt['document_count'] = $this->requestModel->countDocuments($receipt['id']);
            }

            return $this->respond($receipts);

        } catch (\Exception $e) {
            log_message('error', '[BudgetController::getReceipts] ' . $e->getMessage());
            return $this->failServerError('Failed to load receipts: ' . $e->getMessage());
        }
    }

    /**
     * Get complete receipt details
     */
    public function getReceiptDetails($requestId)
    {
        try {
            // Get receipt with items and calculated total
            $receipt = $this->requestModel->getReceiptWithDetails($requestId);

            if (!$receipt) {
                return $this->failNotFound('Receipt not found');
            }

            // Get all related documents with metadata
            $documents = [];

            // RIS (always exists)
            $documents[] = [
                'type' => 'ris',
                'label' => 'RIS - Requisition & Issue Slip',
                'number' => $receipt['ris_number'],
                'color' => 'blue',
                'exists' => true,
                'id' => $requestId
            ];

            // Add IAR, RSMI, RSEPI, RPCPPE, RPCI documents
            $extraDocs = [
                [
                    'type' => 'iar',
                    'label' => 'IAR - Inspection & Acceptance Report',
                    'number' => $receipt['iar_number'] ?? '',
                    'color' => 'orange',
                    'exists' => !empty($receipt['iar_number']),
                    'id' => $requestId
                ],
                [
                    'type' => 'rsmi',
                    'label' => 'RSMI - Report of Supplies and Materials Issued',
                    'number' => $receipt['rsmi_number'] ?? '',
                    'color' => 'green',
                    'exists' => !empty($receipt['rsmi_number']),
                    'id' => $requestId
                ],
                [
                    'type' => 'rsepi',
                    'label' => 'RSEPI - Report of Supplies and Equipment Purchased/Inspected',
                    'number' => $receipt['rsepi_number'] ?? '',
                    'color' => 'purple',
                    'exists' => !empty($receipt['rsepi_number']),
                    'id' => $requestId
                ],
                [
                    'type' => 'rpcppe',
                    'label' => 'RPCPPE - Report on the Physical Count of PPE',
                    'number' => $receipt['rpcppe_number'] ?? '',
                    'color' => 'teal',
                    'exists' => !empty($receipt['rpcppe_number']),
                    'id' => $requestId
                ],
                [
                    'type' => 'rpci',
                    'label' => 'RPCI - Report on the Physical Count of Inventories',
                    'number' => $receipt['rpci_number'] ?? '',
                    'color' => 'brown',
                    'exists' => !empty($receipt['rpci_number']),
                    'id' => $requestId
                ]
            ];
            foreach ($extraDocs as $doc) {
                $documents[] = $doc;
            }

            // Get other related documents
            $relatedDocs = $this->requestModel->getRelatedDocuments($requestId);
            $documents = array_merge($documents, $relatedDocs);

            $receipt['documents'] = $documents;

            return $this->respond($receipt);

        } catch (\Exception $e) {
            log_message('error', '[BudgetController::getReceiptDetails] ' . $e->getMessage());
            return $this->failServerError('Failed to load receipt details: ' . $e->getMessage());
        }
    }

    /**
     * Acknowledge receipt
     */
    public function acknowledgeReceipt()
    {
        try {
            $data = $this->request->getJSON(true);
            
            $requestId = $data['request_id'] ?? null;
            $acknowledgedBy = $data['acknowledged_by'] ?? null;
            $notes = $data['notes'] ?? null;

            if (!$requestId || !$acknowledgedBy) {
                return $this->fail('Missing required fields', 400);
            }

            $success = $this->requestModel->acknowledgeBudgetReceipt($requestId, $acknowledgedBy, $notes);

            if (!$success) {
                return $this->failServerError('Failed to acknowledge receipt');
            }

            return $this->respond([
                'message' => 'Receipt acknowledged successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[BudgetController::acknowledgeReceipt] ' . $e->getMessage());
            return $this->failServerError('Failed to acknowledge receipt: ' . $e->getMessage());
        }
    }

    /**
     * Archive receipt
     */
    public function archiveReceipt()
    {
        try {
            $data = $this->request->getJSON(true);
            
            $requestId = $data['request_id'] ?? null;
            $archivedBy = $data['archived_by'] ?? null;

            if (!$requestId || !$archivedBy) {
                return $this->fail('Missing required fields', 400);
            }

            $success = $this->requestModel->archiveBudgetReceipt($requestId, $archivedBy);

            if (!$success) {
                return $this->failServerError('Failed to archive receipt');
            }

            return $this->respond([
                'message' => 'Receipt archived successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[BudgetController::archiveReceipt] ' . $e->getMessage());
            return $this->failServerError('Failed to archive receipt: ' . $e->getMessage());
        }
    }
}
