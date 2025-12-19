<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\RequestModel;
use App\Models\RequestItemModel;
use App\Models\PrModel;
use App\Models\UserModel;
use App\Models\OfficeModel;
use App\Libraries\EmailService;

class PrController extends ResourceController {
    // GET /ascotinventory/api/v1/requests/pr/list
    public function list() {
        $status = $this->request->getVar('status');
        $division = $this->request->getVar('division');
        if (!$status) {
            return $this->fail('Missing status parameter', 400);
        }

        $prModel = new PrModel();
        $itemModel = new RequestItemModel();
        $requestModel = new RequestModel();
        $userModel = new UserModel();

        $prList = $prModel->where('status', $status)->findAll();
        $filteredPrList = [];
        foreach ($prList as $pr) {
            $request = $requestModel->getRequestDetails($pr['request_id']);
            if ($division) {
                $divisions = array_map('trim', explode(',', strtolower($division)));
                $reqDivLower = isset($request['division']) ? strtolower($request['division']) : '';
                $matched = false;
                foreach ($divisions as $div) {
                    if ($div && strpos($reqDivLower, $div) !== false) {
                        $matched = true;
                        break;
                    }
                }
                if (!$request || !isset($request['division']) || !$matched) {
                    continue; // skip if division does not match any in the list
                }
            }
            $pr['items'] = $itemModel->where('request_id', $pr['request_id'])->findAll();
            $pr['ris'] = $request;
            $pr['office'] = $request ? $request['office_name'] : null;
            $pr['purpose'] = $request ? $request['purpose'] : null;
            $requestor = $request ? $userModel->find($request['user_id']) : null;
            $pr['requestor'] = $requestor ? [
                'id' => $requestor['id'],
                'full_name' => $requestor['full_name'],
                'role' => $requestor['role'],
                'email' => $requestor['email']
            ] : null;
            $filteredPrList[] = $pr;
        }
        return $this->respond($filteredPrList);
    }
    
    // GET /ascotinventory/api/v1/requests/pr/generate/(:num)
    public function generateDraft($risId) {
        $requestModel = new RequestModel();
        $itemModel = new RequestItemModel();

        $ris = $requestModel->getRequestDetails($risId);
        $items = $itemModel->where('request_id', $risId)->findAll();

        if (!$ris) { return $this->failNotFound('RIS not found.'); }

        // Generate PR number: PR-YYYY-XXXXX
        $year = date('Y');
        $prModel = new PrModel();
        $countYear = $prModel->where('YEAR(created_at)', $year)->countAllResults();
        $suggestedPrNo = 'PR-' . $year . '-' . str_pad($countYear + 1, 5, '0', STR_PAD_LEFT);
        return $this->respond([
            'ris_data' => $ris,
            'items' => $items,
            'suggested_pr_no' => $suggestedPrNo
        ]);
    }

    // POST /ascotinventory/api/v1/requests/pr/create
    public function create() {
        $json = $this->request->getJSON();
        $prModel = new PrModel();
        $requestModel = new RequestModel();

        $prId = $prModel->insert([
            'request_id'   => $json->request_id,
            'pr_number'    => $json->pr_number,
            'prepared_by'  => $json->user_id,
            'status'       => 'Pending_Approval',
            'supplier_name' => $json->supplier_name ?? null,
            'delivery_terms' => $json->delivery_terms ?? null,
            'payment_terms' => $json->payment_terms ?? null,
            'mode_of_procurement' => $json->mode_of_procurement ?? null,
            'remarks' => $json->remarks ?? null
        ]);

        // Update items with cost fields, remarks, and form_type if provided
        if (!empty($json->items)) {
            $itemModel = new \App\Models\RequestItemModel();
            foreach ($json->items as $item) {
                $itemModel->update($item->id, [
                    'quantity_requested' => $item->quantity_requested,
                    'estimated_unit_cost' => $item->estimated_unit_cost,
                    'canvassed_unit_cost' => $item->canvassed_unit_cost ?? null,
                    'actual_unit_cost' => $item->actual_unit_cost ?? null,
                    'remarks' => $item->remarks ?? null,
                    'form_type' => $item->form_type ?? ''
                ]);
            }
        }

        $requestModel->update($json->request_id, ['status' => 'PR_Created']);

        return $this->respondCreated(['message' => 'PR Created. Waiting for VPAA Approval.', 'id' => $prId]);
    }

    // GET /ascotinventory/api/v1/requests/pr/details/{id}
    public function details($id) {
        $prModel = new PrModel();
        $requestModel = new RequestModel();
        $itemModel = new RequestItemModel();
        $userModel = model('UserModel');
        $officeModel = model('OfficeModel');

        $pr = $prModel->find($id);
        if (!$pr) return $this->failNotFound('PR not found');

        $request = $requestModel->getRequestDetails($pr['request_id']);
        $items = $itemModel->where('request_id', $pr['request_id'])->findAll();
        $requestor = $userModel->find($request['user_id']);
        $office = $officeModel->find($request['office_id']);

        return $this->respond([
            'pr' => $pr,
            'request' => $request,
            'items' => $items,
            'requestor' => $requestor,
            'office' => $office,
            'purpose' => $request['purpose']
        ]);
    }

    // POST /ascotinventory/api/v1/pr/approve/{id}
    public function approve($id = null) {
        if (!$id) {
            return $this->fail('PR ID is required.', 422);
        }

        $json = $this->request->getJSON();
        $approvedBy = $json->approved_by ?? null;
        $remarks = $json->remarks ?? '';

        if (!$approvedBy) {
            return $this->fail('Approver ID is required.', 422);
        }

        $prModel = new PrModel();
        $pr = $prModel->find($id);

        if (!$pr) {
            return $this->failNotFound('PR not found');
        }

        if ($pr['status'] !== 'Pending_Approval') {
            return $this->fail('Only pending PRs can be approved.', 400);
        }

        // Update PR status to Approved
        $updateData = [
            'status' => 'Approved',
            'approved_by' => $approvedBy,
            'approved_at' => date('Y-m-d H:i:s')
        ];

        $prModel->update($id, $updateData);

        // Update related RIS status
        $requestModel = new RequestModel();
        $requestModel->update($pr['request_id'], [
            'status' => 'VPAA_Signed'
        ]);

        // Send email notification to requestor
        $request = $requestModel->find($pr['request_id']);
        if ($request) {
            $userModel = new UserModel();
            $requestor = $userModel->find($request['user_id']);
            $approver = $userModel->find($approvedBy);
            
            if ($requestor && !empty($requestor['email'])) {
                $emailService = new EmailService();
                $emailService->sendPrApprovedNotification(
                    $requestor['email'],
                    $requestor['full_name'],
                    $pr['pr_number'],
                    $request['ris_number'],
                    $approver['full_name'] ?? 'VPAA',
                    $remarks
                );
            }
        }

        return $this->respond([
            'message' => 'PR approved successfully and forwarded to Procurement.',
            'pr_id' => $id,
            'status' => 'Approved',
            'approved_at' => $updateData['approved_at']
        ]);
    }

    // POST /ascotinventory/api/v1/pr/decline/{id}
    public function decline($id = null) {
        if (!$id) {
            return $this->fail('PR ID is required.', 422);
        }

        $json = $this->request->getJSON();
        $approvedBy = $json->approved_by ?? null;
        $remarks = $json->remarks ?? '';

        if (!$approvedBy) {
            return $this->fail('Approver ID is required.', 422);
        }

        if (empty($remarks)) {
            return $this->fail('Remarks are required when declining a PR.', 422);
        }

        $prModel = new PrModel();
        $pr = $prModel->find($id);

        if (!$pr) {
            return $this->failNotFound('PR not found');
        }

        if ($pr['status'] !== 'Pending_Approval') {
            return $this->fail('Only pending PRs can be declined.', 400);
        }

        // Update PR status to Declined
        $updateData = [
            'remarks' => $remarks,
            'status' => 'Declined',
            'approved_by' => $approvedBy,
            'approved_at' => date('Y-m-d H:i:s')
        ];

        $prModel->update($id, $updateData);

        // Update related RIS status back to Validated
        $requestModel = new RequestModel();
        $requestModel->update($pr['request_id'], [
            'status' => 'Validated'
        ]);

        // Send email notification to requestor
        $request = $requestModel->find($pr['request_id']);
        if ($request) {
            $userModel = new UserModel();
            $requestor = $userModel->find($request['user_id']);
            $approver = $userModel->find($approvedBy);
            
            if ($requestor && !empty($requestor['email'])) {
                $emailService = new EmailService();
                $emailService->sendPrDeclinedNotification(
                    $requestor['email'],
                    $requestor['full_name'],
                    $pr['pr_number'],
                    $request['ris_number'],
                    $approver['full_name'] ?? 'VPAA',
                    $remarks
                );
            }
        }

        return $this->respond([
            'message' => 'PR declined and returned to SPMU Head.',
            'pr_id' => $id,
            'status' => 'Declined',
            'remarks' => $remarks,
            'approved_at' => $updateData['approved_at']
        ]);
    }
}