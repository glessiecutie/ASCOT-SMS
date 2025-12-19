<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\RequestModel;
use App\Models\RequestItemModel;
use App\Models\UserModel;
use App\Libraries\EmailService;

class Ris extends ResourceController {

    // POST /ascotinventory/api/v1/requests/ris/validate
    public function validateRisStatus() {
        $risId = $this->request->getVar('ris_id');
        $approverId = $this->request->getVar('approver_id');
        $status = $this->request->getVar('status');
        $fundCluster = $this->request->getVar('fund_cluster');
        if (!$risId || !$approverId || !$status) {
            return $this->fail('Missing required fields.', 422);
        }
        $requestModel = new RequestModel();
        $ris = $requestModel->find($risId);
        if (!$ris) {
            return $this->failNotFound('RIS not found');
        }
        $updateData = ['status' => $status, 'validated_at' => date('Y-m-d H:i:s')];
        if ($status === 'Validated') {
            $updateData['validated_by'] = $approverId;
            if ($fundCluster) {
                $updateData['fund_cluster'] = $fundCluster;
            }
        }
        $requestModel->update($risId, $updateData);
        $msg = $status === 'Validated' ? 'RIS validated successfully.' : 'RIS reverted to end user.';
        return $this->respond(['message' => $msg, 'ris_id' => $risId, 'status' => $status, 'fund_cluster' => $fundCluster ?? $ris['fund_cluster']]);
    }

    // POST /ascotinventory/api/v1/requests/ris/upload-requirement
    public function uploadRequirement() {
        $request = service('request');
        $requestId = $request->getPost('request_id');
        $file = $request->getFile('requirement');
        if (!$file || !$file->isValid()) {
            return $this->respond(['error' => 'Invalid file upload.'], 422);
        }
        $allowedTypes = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
        $ext = strtolower($file->getExtension());
        if (!in_array($ext, $allowedTypes)) {
            return $this->respond(['error' => 'Only PDF, Word, and Excel files are allowed.'], 422);
        }
        $filename = $file->getRandomName();
        $filepath = WRITEPATH . 'uploads/ris_requirements/';
        if (!is_dir($filepath)) {
            mkdir($filepath, 0777, true);
        }
        $file->move($filepath, $filename);
        $model = new \App\Models\RisRequirementModel();
        $model->insert([
            'request_id' => $requestId,
            'filename' => $filename,
            'filepath' => 'uploads/ris_requirements/' . $filename,
            'uploaded_at' => date('Y-m-d H:i:s')
        ]);
        return $this->respondCreated(['message' => 'Requirement uploaded.', 'filename' => $filename]);
    }

        
    // POST /ascotinventory/api/v1/requests/ris/submit-to-budget
    public function submitToBudget($id) {
        $requestModel = new RequestModel();
        $ris = $requestModel->find($id);
        if (!$ris) {
            return $this->failNotFound('RIS not found');
        }
        if ($ris['status'] !== 'Completed') {
            return $this->fail('Only RIS with status Completed can be submitted to budget.', 400);
        }
        $requestModel->update($id, ['status' => 'Submitted_to_Budget']);
        return $this->respond(['message' => 'RIS submitted to budget.', 'id' => $id]);
    }
        // GET /ascotinventory/api/v1/requests/ris/readyfordraft
        public function getReadyForDrafting() {
            try {
                $requestModel = new \App\Models\RequestModel();
                $result = $requestModel->getReadyForDrafting();

                // Attach procured items to each RIS
                $itemModel = new \App\Models\RequestItemModel();
                foreach ($result as &$ris) {
                    $ris['items'] = $itemModel
                        ->select('id, description, unit, quantity_requested, estimated_unit_cost')
                        ->where('request_id', $ris['id'])
                        ->findAll();
                }
                unset($ris);

                return $this->respond($result);
            } catch (\Exception $e) {
                log_message('error', 'Failed to get ready for drafting: ' . $e->getMessage());
                return $this->fail('Failed to retrieve RIS ready for drafting', 500);
            }
        }

        // GET /ascotinventory/api/v1/requests/ris/list?user_id=123&status=Completed,Submitted_to_Budget
        public function listByUser() {
            try {
                $userId = $this->request->getVar('user_id');
                $status = $this->request->getVar('status');
                
                $requestModel = new \App\Models\RequestModel();
                $statuses = $status ? explode(',', $status) : null;
                $risList = $requestModel->listByUser($userId, $statuses);

                // Attach items and total amount for each RIS
                $itemModel = new \App\Models\RequestItemModel();
                foreach ($risList as &$ris) {
                    $items = $itemModel->where('request_id', $ris['id'])->findAll();
                    $ris['items'] = $items;
                    $ris['total_amount'] = array_sum(array_map(function($item) {
                        return floatval($item['estimated_unit_cost'] ?? 0) * floatval($item['quantity_requested'] ?? 0);
                    }, $items));
                }
                unset($ris);
                
                return $this->respond($risList);
            } catch (\Exception $e) {
                log_message('error', 'Failed to list RIS by user: ' . $e->getMessage());
                return $this->fail('Failed to retrieve RIS list', 500);
            }
        }

        // GET /ascotinventory/api/v1/requests/all
        public function getAllRequests($id) {
            try {
                $requestModel = new \App\Models\RequestModel();
                $allRequests = $requestModel->getAllWithDetails($id);

                // Attach items and total amount for each request
                $itemModel = new \App\Models\RequestItemModel();
                foreach ($allRequests as &$request) {
                    $items = $itemModel->where('request_id', $request['id'])->findAll();
                    $request['items'] = $items;
                    $request['total_amount'] = array_sum(array_map(function($item) {
                        return floatval($item['estimated_unit_cost'] ?? 0) * floatval($item['quantity_requested'] ?? 0);
                    }, $items));
                    $request['item_count'] = count($items);
                }
                unset($request);
                
                return $this->respond($allRequests);
            } catch (\Exception $e) {
                log_message('error', 'Failed to get all requests: ' . $e->getMessage());
                return $this->fail('Failed to retrieve all requests', 500);
            }
        }

    // POST /ascotinventory/api/v1/requests/ris/submit
    public function submit() {
        try {
            $json = $this->request->getJSON();

            $requestModel = new RequestModel();
            
            $requestData = [
                'user_id'      => $json->user_id,
                'office_id'    => $json->office_id,
                'division'     => $json->division,
                'purpose'      => $json->purpose,
                'status'       => 'Submitted'
            ];

            $items = [];
            foreach ($json->items as $item) {
                $items[] = [
                    'description'         => $item->description,
                    'specification'       => $item->specification ?? '',
                    'unit'                => $item->unit,
                    'quantity_requested'  => $item->quantity,
                    'estimated_unit_cost' => $item->estimated_cost,
                ];
            }

            $requestId = $requestModel->createWithItems($requestData, $items);

            if (!$requestId) {
                return $this->failServerError('Transaction Failed during RIS submission.');
            }

            // Get the created RIS to retrieve the RIS number
            $createdRis = $requestModel->find($requestId);

            return $this->respondCreated([
                'message' => 'RIS Submitted Successfully', 
                'ris_id' => $requestId, 
                'ris_number' => $createdRis['ris_number']
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Failed to submit RIS: ' . $e->getMessage());
            return $this->failServerError('Failed to submit RIS');
        }
    }

    // GET /ascotinventory/api/v1/requests/ris/readyforissuance
    public function getReadyForIssuance() {
        try {
            $requestModel = new \App\Models\RequestModel();
            $result = $requestModel->getReadyForIssuance();

            $itemModel = new \App\Models\RequestItemModel();
            foreach ($result as &$ris) {
                $items = $itemModel->where('request_id', $ris['id'])->findAll();
                $ris['property_count'] = count(array_filter($items, function($i) { return isset($i['is_ppe']) && $i['is_ppe']; }));
                $ris['supply_count'] = count(array_filter($items, function($i) { return !isset($i['is_ppe']) || !$i['is_ppe']; }));
            }
            unset($ris);

            return $this->respond($result);
        } catch (\Exception $e) {
            log_message('error', 'Failed to get ready for issuance: ' . $e->getMessage());
            return $this->fail('Failed to retrieve RIS ready for issuance', 500);
        }
    }

    // GET /ascotinventory/api/v1/requests/ris/items/{id}
    public function getRisItems($id) {
        $itemModel = new \App\Models\RequestItemModel();
        $items = $itemModel->select('id, request_id, description, unit, quantity_requested, quantity_issued, estimated_unit_cost, actual_unit_cost, canvassed_unit_cost, stock_available, is_ppe')->where('request_id', $id)->findAll();
        return $this->respond($items);
    }

    // GET /ascotinventory/api/v1/requests/ris/requirements/{request_id}
    public function getRequirements($requestId) {
        $model = new \App\Models\RisRequirementModel();
        $files = $model->where('request_id', $requestId)->findAll();
        
        // Add full URL to each file
        foreach ($files as $file) {
            $file['url'] = base_url('writable/' . $file['filepath']);
        }
        
        return $this->respond($files);
    }

    // GET /ascotinventory/api/v1/requests/ris/view/{id}
    public function viewRis($id) {
        try {
            $requestModel = new \App\Models\RequestModel();
            $ris = $requestModel->getWithFullDetails($id);
            
            if (!$ris) {
                return $this->failNotFound('RIS not found');
            }

            // Get items
            $itemModel = new \App\Models\RequestItemModel();
            $items = $itemModel->where('request_id', $id)->findAll();
            $ris['items'] = $items;
            
            // Calculate totals
            $ris['total_amount'] = array_sum(array_map(function($item) {
                return floatval($item['estimated_unit_cost'] ?? 0) * floatval($item['quantity_requested'] ?? 0);
            }, $items));
            
            // Get uploaded requirements/documents
            $requirementModel = new \App\Models\RisRequirementModel();
            $requirements = $requirementModel->where('request_id', $id)->findAll();
            foreach ($requirements as &$req) {
                $req['url'] = base_url('ascotinventory/api/v1/ris-requirements/view/' . $req['id']);
            }
            $ris['files'] = $requirements;
            
            return $this->respond($ris);
        } catch (\Exception $e) {
            log_message('error', 'Failed to view RIS: ' . $e->getMessage());
            return $this->fail('Failed to retrieve RIS details', 500);
        }
    }

    // GET /ascotinventory/api/v1/requests/ris/download-requirement/{id}
    public function downloadRequirement($id) {
        $model = new \App\Models\RisRequirementModel();
        $file = $model->find($id);
        
        if (!$file) {
            return $this->failNotFound('File not found');
        }
        
        $filepath = WRITEPATH . $file['filepath'];
        
        if (!file_exists($filepath)) {
            return $this->failNotFound('File does not exist on server');
        }
        
        return $this->response->download($filepath, null)->setFileName($file['filename']);
    }

    // POST /ascotinventory/api/v1/requests/items/update-actual-cost
    public function updateActualUnitCost()
    {
        $itemId = $this->request->getVar('item_id');
        $actualUnitCost = $this->request->getVar('actual_unit_cost');
        if (!$itemId || $actualUnitCost === null) {
            return $this->fail('Missing item_id or actual_unit_cost.', 422);
        }
        $itemModel = new RequestItemModel();
        $item = $itemModel->find($itemId);
        if (!$item) {
            return $this->failNotFound('Request item not found.');
        }
        $itemModel->update($itemId, ['actual_unit_cost' => $actualUnitCost]);
        return $this->respond(['message' => 'Actual Unit Cost updated.', 'item_id' => $itemId, 'actual_unit_cost' => $actualUnitCost]);
    }

    // POST /ascotinventory/api/v1/requests/ris/move-to-inspection
    public function moveToInspection()
    {
        $risId = $this->request->getVar('ris_id');
        if (!$risId) {
            return $this->fail('Missing ris_id.', 422);
        }
        $requestModel = new RequestModel();
        $ris = $requestModel->find($risId);
        if (!$ris) {
            return $this->failNotFound('RIS not found');
        }
        // Update status to Inspection
        $requestModel->update($risId, ['status' => 'For_Inspection']);
        return $this->respond(['message' => 'RIS moved to inspection.', 'ris_id' => $risId]);
    }

    // POST /ascotinventory/api/v1/ris/validateRequest/{id}
    public function validateRequest($id = null)
    {
        if (!$id) {
            return $this->fail('RIS ID is required.', 422);
        }

        $json = $this->request->getJSON();
        $validatedBy = $json->validated_by ?? null;
        $remarks = $json->remarks ?? '';

        if (!$validatedBy) {
            return $this->fail('Validator ID is required.', 422);
        }

        $requestModel = new RequestModel();
        $ris = $requestModel->find($id);

        if (!$ris) {
            return $this->failNotFound('RIS not found');
        }

        if ($ris['status'] !== 'Submitted') {
            return $this->fail('Only submitted RIS can be validated.', 400);
        }

        // Update RIS to Validated status
        $updateData = [
            'status' => 'Validated',
            'fund_cluster' => $json->fund_cluster ?? $ris['fund_cluster'],
            'validated_by' => $validatedBy,
            'validated_at' => date('Y-m-d H:i:s')
        ];

        $requestModel->update($id, $updateData);

        // Send email notification to requestor
        $userModel = new UserModel();
        $requestor = $userModel->find($ris['user_id']);
        $validator = $userModel->find($validatedBy);
        
        if ($requestor && !empty($requestor['email'])) {
            $emailService = new EmailService();
            $emailService->sendRisValidatedNotification(
                $requestor['email'],
                $requestor['full_name'],
                $ris['ris_number'],
                $validator['full_name'] ?? 'SPMU Staff',
                $remarks
            );
        }

        return $this->respond([
            'message' => 'RIS validated successfully and ready for PR creation.',
            'ris_id' => $id,
            'status' => 'Validated',
            'validated_at' => $updateData['validated_at']
        ]);
    }

    // POST /ascotinventory/api/v1/ris/decline/{id}
    public function decline($id = null)
    {
        if (!$id) {
            return $this->fail('RIS ID is required.', 422);
        }

        $json = $this->request->getJSON();
        $validatedBy = $json->validated_by ?? null;
        $remarks = $json->remarks ?? '';

        if (!$validatedBy) {
            return $this->fail('Validator ID is required.', 422);
        }

        if (empty($remarks)) {
            return $this->fail('Remarks are required when declining a RIS.', 422);
        }

        $requestModel = new RequestModel();
        $ris = $requestModel->find($id);

        if (!$ris) {
            return $this->failNotFound('RIS not found');
        }

        if ($ris['status'] !== 'Submitted') {
            return $this->fail('Only submitted RIS can be declined.', 400);
        }

        // Update RIS to Declined status
        $updateData = [
            'status' => 'Declined',
            'validated_by' => $validatedBy,
            'validated_at' => date('Y-m-d H:i:s')
        ];

        $requestModel->update($id, $updateData);

        // Send email notification to requestor
        $userModel = new UserModel();
        $requestor = $userModel->find($ris['user_id']);
        $validator = $userModel->find($validatedBy);
        
        if ($requestor && !empty($requestor['email'])) {
            $emailService = new EmailService();
            $emailService->sendRisDeclinedNotification(
                $requestor['email'],
                $requestor['full_name'],
                $ris['ris_number'],
                $validator['full_name'] ?? 'SPMU Staff',
                $remarks
            );
        }

        return $this->respond([
            'message' => 'RIS declined and returned to end user.',
            'ris_id' => $id,
            'status' => 'Declined',
            'remarks' => $remarks,
            'validated_at' => $updateData['validated_at']
        ]);
    }

    // GET /ascotinventory/api/v1/ris/list
    public function list()
    {
        try {
            $status = $this->request->getVar('status');
            $officeId = $this->request->getVar('office_id');
            
            $requestModel = new \App\Models\RequestModel();
            $result = $requestModel->getListWithFilters($status, $officeId);
            
            return $this->respond($result);
        } catch (\Exception $e) {
            log_message('error', 'Failed to get RIS list: ' . $e->getMessage());
            return $this->fail('Failed to retrieve RIS list', 500);
        }
    }
}