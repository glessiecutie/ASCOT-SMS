<?php

namespace App\Controllers;

use App\Models\RequestModel;
use App\Models\RequestItemModel;
use App\Models\InspectionModel;
use App\Models\ScarModel;
use App\Models\IcsModel;
use App\Models\IcsItemModel;
use App\Models\RsepiModel;
use App\Models\RsepiItemModel;
use App\Models\ParModel;
use App\Models\ParItemModel;
use App\Models\SpmuModel;
use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class SpmuController extends ResourceController
{
    use ResponseTrait;

    protected $requestModel;
    protected $requestItemModel;
    protected $inspectionModel;
    protected $scarModel;
    protected $icsModel;
    protected $icsItemModel;
    protected $rsepiModel;
    protected $rsepiItemModel;
    protected $parModel;
    protected $parItemModel;
    protected $spmuModel;

    public function __construct()
    {
        $this->requestModel = new RequestModel();
        $this->requestItemModel = new RequestItemModel();
        $this->inspectionModel = new InspectionModel();
        $this->spmuModel = new SpmuModel();

        // Load models
        $this->icsModel = new IcsModel();
        $this->icsItemModel = new IcsItemModel();
        $this->rsepiModel = new RsepiModel();
        $this->rsepiItemModel = new RsepiItemModel();
        $this->parModel = new ParModel();
        $this->parItemModel = new ParItemModel();
    }

    /**
     * Get dashboard counts for SPMU Head (Processing, Validation, Final Issuance)
     * GET /spmu/dashboard-counts
     */
    public function dashboardCounts()
    {
        // Define status values for each count
        $processingStatuses = ['IAR_Completed'];
        $validationStatuses = ['Submitted'];
        $finalIssuanceStatuses = ['Final_Issuance'];

        $processingCount = $this->requestModel->whereIn('status', $processingStatuses)->countAllResults();
        $validationCount = $this->requestModel->whereIn('status', $validationStatuses)->countAllResults();
        $finalIssuanceCount = $this->requestModel->whereIn('status', $finalIssuanceStatuses)->countAllResults();
        // Returns: count of incomplete PRT using parItemModel
        $returnCount = 0;
        // Transfer: count of incomplete PRS using icsItemModel
        $transferCount = 0;

        return $this->respond([
            'processing' => $processingCount,
            'validation' => $validationCount,
            'finalIssuance' => $finalIssuanceCount,
            'returns' => $returnCount,
            'transfer' => $transferCount
        ]);
    }
    /**
     * SPMU Head Dashboard: Breakdown list of all ICS and PAR items, searchable & filterable
     * GET /spmu/item-breakdown?type=ICS|PAR&search=...
     */
    public function itemBreakdown()
    {
        $type = service('request')->getVar('type'); // ICS or PAR
        $search = service('request')->getVar('search');

        if ($type === 'PAR') {
            $model = $this->parItemModel;
        } else {
            $model = $this->icsItemModel;
        }

        $builder = $model->builder();
        if ($search) {
            $builder->groupStart()
                ->like('description', $search)
                ->orLike('property_number', $search)
                ->groupEnd();
        }
        $items = $builder->get()->getResultArray();

        return $this->respond($items);
    }

    /**
     * Get all inspected items forwarded to SPMU
     * GET /spmu/inspected-items
     */
    public function getInspectedItems()
    {
        try {
            $status = service('request')->getVar('status') ?? 'IAR_Completed';
            
            // Handle multiple statuses
            $statusArray = explode(',', $status);
            
            $result = $this->spmuModel->getInspectedItems($statusArray);
            
            return $this->respond($result);
        } catch (\Exception $e) {
            log_message('error', '[SpmuController::getInspectedItems] ' . $e->getMessage());
            return $this->failServerError('Failed to fetch inspected items: ' . $e->getMessage());
        }
    }

    /**
     * Get inspection details with items
     * GET /spmu/inspection-details/{id}
     */
    public function getInspectionDetails($requestId)
    {
        try {
            // Get request details with IAR information
            $request = $this->spmuModel->getInspectionDetails($requestId);

            if (!$request) {
                return $this->failNotFound('Request not found');
            }

            // Get items with inspection details
            $items = $this->spmuModel->getInspectionItems($requestId);
            $request['items'] = $items;

            return $this->respond($request);
        } catch (\Exception $e) {
            log_message('error', '[SpmuController::getInspectionDetails] ' . $e->getMessage());
            return $this->failServerError('Failed to fetch inspection details: ' . $e->getMessage());
        }
    }

    /**
     * Process inspected items and issue documents (SCAR, ICS, RSEPI, PAR)
     * POST /spmu/process-and-issue
     */
    public function processAndIssueDocuments()
    {
        try {
            $data = service('request')->getJSON();
            // Validate required fields
            if (empty($data->request_id) || empty($data->items)) {
                return $this->fail('Missing required fields: request_id, items');
            }

            $requestId = $data->request_id;
            $processedBy = isset($data->processed_by) ? $data->processed_by : null;
            $items = $data->items;
            $results = $this->spmuModel->processAndIssueDocuments($requestId, $data, $items, $processedBy);

            if ($results === false) {
                return $this->failServerError('Failed to process items');
            }

            // Audit log for document/item issuance
            $auditLogModel = new \App\Models\AuditLogModel();
            $auditLogModel->insert([
                'table_name' => 'spmu_documents',
                'record_id' => $requestId,
                'action' => 'issue',
                'user_id' => $processedBy,
                'old_values' => null,
                'new_values' => json_encode($data),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            return $this->respond([
                'message' => 'Items processed and documents issued successfully',
                'data' => $results
            ], 200);

        } catch (\Exception $e) {
            log_message('error', '[SpmuController::processAndIssueDocuments] ' . $e->getMessage());
            return $this->failServerError('Failed to process items: ' . $e->getMessage());
        }
    }

    /**
     * Get requests ready for final issuance
     */
    public function getReadyForIssuance()
    {
        try {
            $status = service('request')->getVar('status') ?? 'Documents_Issued,Items_Issued';
            
            // Support multiple statuses
            $statuses = explode(',', $status);
            
            $requests = $this->spmuModel->getReadyForIssuance($statuses);

            // Convert has_* fields to boolean
            foreach ($requests as &$request) {
                $request['has_pr'] = (bool) $request['has_pr'];
                $request['has_iar'] = (bool) $request['has_iar'];
                $request['has_ics'] = (bool) $request['has_ics'];
                $request['has_rsmi'] = (bool) $request['has_rsmi'];
                $request['has_par'] = (bool) $request['has_par'];
                $request['has_rsepi'] = (bool) $request['has_rsepi'];
                $request['has_rpci'] = (bool) $request['has_rpci'];
                $request['has_rpcppe'] = (bool) $request['has_rpcppe'];
            }

            return $this->respond($requests);

        } catch (\Exception $e) {
            log_message('error', '[SpmuController::getReadyForIssuance] ' . $e->getMessage());
            return $this->failServerError('Failed to load requests: ' . $e->getMessage());
        }
    }
    /**
     * Get complete request details with all documents
     */
    public function getRequestFullDetails($requestId)
    {
        try {
            $request = $this->spmuModel->getRequestWithAllDocuments($requestId);

            if (!$request) {
                return $this->failNotFound('Request not found');
            }

            return $this->respond($request);

        } catch (\Exception $e) {
            log_message('error', '[SpmuController::getRequestFullDetails] ' . $e->getMessage());
            return $this->failServerError('Failed to load request details: ' . $e->getMessage());
        }
    }

    /**
     * Issue items to end user
     */
    public function issueToEndUser()
    {
        try {
            $data = service('request')->getJSON();
            
            $requestId = $data->request_id ?? null;
            $issuedBy = $data->issued_by ?? null;

            if (!$requestId || !$issuedBy) {
                return $this->fail('Missing required fields', 400);
            }

            $success = $this->spmuModel->updateStatusWithHistory(
                $requestId, 
                'Items_Issued', 
                'Documents_Issued', 
                $issuedBy, 
                'Items issued to end user'
            );

            if (!$success) {
                return $this->failServerError('Failed to update request status');
            }

            return $this->respond([
                'message' => 'Items issued to end user successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[SpmuController::issueToEndUser] ' . $e->getMessage());
            return $this->failServerError('Failed to issue items: ' . $e->getMessage());
        }
    }

    /**
     * Send documents to Budget Office
     */
    public function sendToBudget()
    {
        try {
            $data = service('request')->getJSON();
            
            $requestId = $data->request_id ?? null;
            $sentBy = $data->sent_by ?? null;

            if (!$requestId || !$sentBy) {
                return $this->fail('Missing required fields', 400);
            }

            $success = $this->spmuModel->updateStatusWithHistory(
                $requestId,
                'Sent_to_Budget',
                'Items_Issued',
                $sentBy,
                'Documents sent to Budget Office for record keeping'
            );

            if (!$success) {
                return $this->failServerError('Failed to send documents');
            }

            return $this->respond([
                'message' => 'Documents sent to Budget Office successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[SpmuController::sendToBudget] ' . $e->getMessage());
            return $this->failServerError('Failed to send documents: ' . $e->getMessage());
        }
    }
}
