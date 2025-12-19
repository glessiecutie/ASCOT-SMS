<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\ReceivingModel;
use App\Models\InventoryMasterModel;
use App\Models\PurchaseRequestModel;
use App\Models\InspectionAcceptanceModel;
use App\Models\InspectionItemsModel;
use App\Models\InspectionScarModel;
use App\Models\RequestModel;

class IarController extends ResourceController {
        // GET /receiving/iar/awaiting-delivery - Get requests awaiting delivery for IAR creation
        public function getAwaitingDelivery() {
            try {
                $iarModel = new InspectionAcceptanceModel();
                $requests = $iarModel->getAwaitingDelivery();
                
                foreach ($requests as &$request) {
                    $request['iar_created'] = !empty($request['iar_id']);
                }
                
                return $this->respond($requests);
            } catch (\Exception $e) {
                log_message('error', 'Get Awaiting Delivery error: ' . $e->getMessage());
                return $this->failServerError('Failed to fetch awaiting delivery requests.');
            }
        }

        // POST /receiving/iar/create - Create IAR record (marks delivery received)
        public function createIAR() {
            try {
                $json = json_decode($this->request->getBody());
                $iarModel = new InspectionAcceptanceModel();
                $data = [
                    'pr_id' => $json->pr_id,
                    'iar_number' => $json->iar_number,
                    'supplier_name' => $json->supplier_name,
                    'inspection_status' => 'Pending',
                    'inspected_by' => $json->inspected_by_user_id ?? null,
                    'sub_inspector' => $json->sub_inspectors ?? null,
                    'accepted_by' => $json->accepted_by_user_id ?? null,
                    'date_received' => $json->date_received ?? date('Y-m-d')
                ];
                $receivingId = $iarModel->createWithRequestUpdate($data);
                if (!$receivingId) {
                    return $this->fail('Failed to create IAR', 500);
                }
                // Audit log for IAR creation
                $auditLogModel = new \App\Models\AuditLogModel();
                $userId = $json->accepted_by_user_id ?? null;
                $auditLogModel->insert([
                    'table_name' => 'inspection_acceptance',
                    'record_id' => $receivingId,
                    'action' => 'create',
                    'user_id' => $userId,
                    'old_values' => null,
                    'new_values' => json_encode($data),
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                return $this->respondCreated(['message' => 'IAR created successfully', 'id' => $receivingId]);
            } catch (\Exception $e) {
                log_message('error', 'Create IAR error: ' . $e->getMessage());
                return $this->failServerError('Failed to create IAR.');
            }
        }

        // POST /receiving/iar/save - Save inspection details for review
        public function saveInspectionDetails() {
            try {
                $json = json_decode($this->request->getBody());
                $iarModel = new InspectionAcceptanceModel();
                $itemsModel = new InspectionItemsModel();
                $scarModel = new InspectionScarModel();
                $db = \Config\Database::connect();
                $db->transStart();
                // Upsert logic: if exists, update; else, insert
                $existing = $iarModel->getByPrId($json->pr_id);
                $data = [
                    'pr_id' => $json->pr_id,
                    'iar_number' => $json->iar_number,
                    'supplier_name' => $json->supplier_name,
                    'inspection_status' => $json->passed ? 'Accepted' : 'Pending',
                    'inspected_by' => $json->inspected_by_user_id ?? null,
                    'sub_inspector' => $json->sub_inspectors ?? null,
                    'accepted_by' => $json->accepted_by_user_id ?? null,
                    'date_received' => $json->date_received ?? null
                ];
                if ($existing) {
                    $iarModel->update($existing['id'], $data);
                    $receivingId = $existing['id'];
                } else {
                    $iarModel->insert($data);
                    $receivingId = $iarModel->getInsertID();
                }
                // Audit log for inspection details save
                $auditLogModel = new \App\Models\AuditLogModel();
                $userId = $json->inspected_by_user_id ?? null;
                $auditLogModel->insert([
                    'table_name' => 'inspection_acceptance',
                    'record_id' => $receivingId,
                    'action' => $existing ? 'update' : 'create',
                    'user_id' => $userId,
                    'old_values' => $existing ? json_encode($existing) : null,
                    'new_values' => json_encode($data),
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                // Clear existing items and SCARs
                $itemsModel->deleteByIarId($receivingId);
                $scarModel->deleteByIarId($receivingId);
                // Insert inspection items and SCARs
                foreach ($json->items as $itemRow) {
                    if (isset($itemRow->quantity_accepted) && $itemRow->quantity_accepted > 0) {
                        $result = $itemsModel->insert([
                            'inspection_acceptance_id' => $receivingId,
                            'pr_item_id' => $itemRow->pr_item_id,
                            'description' => $itemRow->description,
                            'unit' => $itemRow->unit,
                            'quantity_ordered' => $itemRow->quantity_ordered,
                            'quantity_delivered' => $itemRow->quantity_delivered,
                            'quantity_accepted' => $itemRow->quantity_accepted,
                            'acceptance_status' => $itemRow->acceptance_status,
                            'remarks' => $itemRow->remarks
                        ]);
                        if (!$result) {
                            $db->transRollback();
                            return $this->respond(['message' => 'Inspection items details not saved.', 'id' => $receivingId]);
                        }
                    }
                    if (isset($itemRow->quantity_defective) && $itemRow->quantity_defective > 0) {
                        $result = $scarModel->insert([
                            'inspection_acceptance_id' => $receivingId,
                            'pr_item_id' => $itemRow->pr_item_id,
                            'description' => $itemRow->description,
                            'unit' => $itemRow->unit,
                            'quantity_delivered' => $itemRow->quantity_delivered,
                            'quantity_defective' => $itemRow->quantity_defective,
                            'remarks' => isset($itemRow->defective_remarks) ? $itemRow->defective_remarks : $itemRow->remarks
                        ]);
                        if (!$result) {
                            $db->transRollback();
                            return $this->respond(['message' => 'Inspection SCAR details not saved.', 'id' => $receivingId]);
                        } 
                    }
                }
                $db->transComplete();
                return $this->respond(['message' => 'Inspection details saved.', 'id' => $receivingId]);
            } catch (\Exception $e) {
                log_message('error', 'Save Inspection Details error: ' . $e->getMessage());
                return $this->failServerError('Failed to save inspection details.');
            }
        }

        // POST /receiving/iar/pdf/preview - Generate PDF preview for IAR
        public function previewIarPdf() {
            $json = json_decode($this->request->getBody());
            // TODO: Implement PDF generation logic using Dompdf, similar to submitIar, but do not save/complete
            // For now, return a dummy PDF
            $pdf = new \Dompdf\Dompdf();
            $pdf->loadHtml('<h1>IAR PDF Preview</h1><p>This is a preview. Implement full format as needed.</p>');
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();
            return $this->response->setHeader('Content-Type', 'application/pdf')->setBody($pdf->output());
        }
    // 🆕 NEW API FUNCTION: GET /ascotinventory/api/v1/receiving/pr/readyforiar
    public function getReadyForIar() {
        try {
            $prModel = new PurchaseRequestModel();
            $itemModel = new \App\Models\RequestItemModel();

            // Only show PRs linked to RIS requests with status 'For_Inspection' and no IAR
            $pendingPrs = $prModel
                ->select('purchase_requests.*, requests.id as request_id, users.full_name as requestor_name, offices.name as office_name, requests.ris_number, requests.status as ris_status, purchase_requests.initial_total_cost')
                ->join('requests', 'requests.id = purchase_requests.request_id')
                ->join('users', 'users.id = requests.user_id')
                ->join('offices', 'offices.id = requests.office_id')
                ->where('requests.status', 'For_Inspection')
                ->findAll();

            // Attach items and supplier name to each PR
            foreach ($pendingPrs as &$pr) {
                $pr['items'] = $itemModel->where('request_id', $pr['request_id'])->findAll();
                $pr['supplier_name'] = $pr['supplier_name'] ?? '';
            }
            unset($pr);

            return $this->respond($pendingPrs);
        } catch (\Exception $e) {
            log_message('error', 'Get Ready For IAR error: ' . $e->getMessage());
            return $this->failServerError('Failed to fetch ready for IAR PRs.');
        }
    }

    // POST /ascotinventory/api/v1/receiving/iar/submit
    public function submitIar() {
        try {
            $json = json_decode($this->request->getBody());
            $receivingModel = new ReceivingModel();
            $inventoryModel = new InventoryMasterModel();
            $prModel = new \App\Models\PrModel();
            $iarModel = new InspectionAcceptanceModel();
            $itemsModel = new InspectionItemsModel();
            $scarModel = new InspectionScarModel();
            
            $db = \Config\Database::connect();
            $db->transStart();

            $receivingModel->insert([
                'pr_id'           => $json->pr_id,
                'iar_number'      => $json->iar_number,
                'supplier_name'   => $json->supplier_name,
                'inspection_status' => $json->passed ? 'Accepted' : 'Rejected',
                'inspected_by'    => isset($json->inspected_by_user_id) ? $json->inspected_by_user_id : null,
                'sub_inspector'    => $json->sub_inspectors ?? null,
                'accepted_by'     => $json->accepted_by_user_id
            ]);
            $receivingId = $db->insertID();
            log_message('debug', 'Inserted receiving report: ' . json_encode($json));

            $acceptedCount = 0;
            $itemsModel->deleteByIarId($receivingId);
            $scarModel->deleteByIarId($receivingId);
            
            foreach ($json->items as $item) {
                $itemsModel->insert([
                    'inspection_acceptance_id' => $receivingId,
                    'pr_item_id' => $item->pr_item_id,
                    'description' => $item->description,
                    'unit' => $item->unit,
                    'quantity_ordered' => $item->quantity_ordered,
                    'quantity_delivered' => $item->quantity_delivered,
                    'quantity_accepted' => $item->quantity_accepted,
                    'acceptance_status' => $item->acceptance_status,
                    'remarks' => $item->remarks
                ]);
                log_message('debug', 'Inserted inspection item: ' . json_encode($item));
                
                // Insert defective items into inspection_scar if quantity_defective is provided and > 0
                if (isset($item->quantity_defective) && $item->quantity_defective > 0) {
                    $scarModel->insert([
                        'inspection_acceptance_id' => $receivingId,
                        'pr_item_id' => $item->pr_item_id,
                        'description' => $item->description,
                        'unit' => $item->unit,
                        'quantity_delivered' => $item->quantity_delivered,
                        'quantity_defective' => $item->quantity_defective,
                        'remarks' => isset($item->defective_remarks) ? $item->defective_remarks : $item->remarks
                    ]);
                    log_message('debug', 'Inserted defective item into inspection_scar: ' . json_encode($item));
                }
                
                // Master Inventory Update Logic
                if ($item->quantity_accepted > 0 && $item->acceptance_status === 'Accepted') {
                    $acceptedCount++;
                    $existingItem = $inventoryModel->where('description', $item->description)->first();
                    if ($existingItem) {
                        $inventoryModel->update($existingItem['id'], ['total_stock' => $existingItem['total_stock'] + $item->quantity_accepted]);
                        log_message('debug', 'Updated inventory item: ' . $existingItem['id']);
                    } else {
                        $inventoryModel->insert([
                            'ris_id' => $item->request_id,
                            'description' => $item->description,
                            'unit_cost' => $item->unit_cost,
                            'is_ppe' => ($item->unit_cost >= 5000),
                            'total_stock' => $item->quantity_accepted
                        ]);
                        log_message('debug', 'Inserted new inventory item: ' . $item->description);
                    }
                }
            }
            
            // Update RIS request status to IAR_Completed after inspection
            $iarModel->updateRequestStatusToCompleted($json->pr_id);

            $db->transComplete();
            
            if ($db->transStatus() === FALSE) {
                $dbError = $db->error();
                log_message('error', 'IAR transaction failed: ' . $dbError['message']);
                return $this->failServerError('IAR transaction failed: ' . $dbError['message']);
            }
            
            return $this->respondCreated(['message' => 'IAR Submitted. Inventory Updated.', 'id' => $receivingId]);
        } catch (\Exception $e) {
            log_message('error', 'Submit IAR error: ' . $e->getMessage());
            return $this->failServerError('Failed to submit IAR.');
        }
    }

    // GET /ascotinventory/api/v1/receiving/iar/list
    public function getIarList() {
        try {
            $receivingModel = new ReceivingModel();
            $iarList = $receivingModel->findAll();
            return $this->respond($iarList);
        } catch (\Exception $e) {
            log_message('error', 'Get IAR List error: ' . $e->getMessage());
            return $this->failServerError('Failed to fetch IAR list.');
        }
    }

    // GET /ascotinventory/api/v1/receiving/iar/items/{id}
    public function getIarItems($id) {
        try {
            $itemsModel = new InspectionItemsModel();
            $items = $itemsModel->getWithScarDetails($id);
            return $this->respond($items);
        } catch (\Exception $e) {
            log_message('error', 'Get IAR Items error: ' . $e->getMessage());
            return $this->failServerError('Failed to fetch IAR items.');
        }
    }

    // GET /ascotinventory/api/v1/receiving/iar/form/(:num) - Logic for getIarForm (omitted for brevity)
    // GET /receiving/iar/form/{pr_id} - Return inspection_acceptance and items for a PR
    public function getIarForm($pr_id) {
        try {
            $iarModel = new InspectionAcceptanceModel();
            $iarData = $iarModel->getIarFormByPrId($pr_id);
            
            if (!$iarData) {
                return $this->failNotFound('Purchase Request not found.');
            }

            // Map/normalize fields for frontend
            if (isset($iarData['items'])) {
                foreach ($iarData['items'] as &$item) {
                    $item['scar_id'] = $item['scar_id'] ?? null;
                    $item['status'] = $item['status'] ?? '';
                    $item['scar_reason'] = $item['scar_reason'] ?? '';
                    $item['pr_item_id'] = $item['id'];
                    $item['unit_cost'] = $item['estimated_unit_cost'] ?? $item['unit_cost'] ?? 0;
                    $item['description'] = $item['description'];
                    $item['unit'] = $item['unit'];
                    $item['quantity_ordered'] = $item['quantity_requested'] ?? $item['quantity_ordered'];
                    $item['quantity_delivered'] = $item['quantity_delivered'] ?? 0;
                    $item['quantity_accepted'] = $item['quantity_accepted'] ?? 0;
                    $item['acceptance_status'] = $item['acceptance_status'] ?? '';
                    $item['remarks'] = $item['remarks'] ?? '';
                    $item['quantity_defective'] = $item['quantity_defective'] ?? 0;
                    $item['defective_remarks'] = $item['defective_remarks'] ?? '';
                }
                unset($item);
            }
            
            return $this->respond($iarData);
        } catch (\Exception $e) {
            log_message('error', 'Get IAR Form error: ' . $e->getMessage());
            return $this->failServerError('Failed to fetch IAR form.');
        }
    }

    // GET /receiving/iar/scar/preview/{scar_id} - Preview SCAR form as PDF
    public function previewScarPdf($scar_id) {
        try {
            $scarModel = new InspectionScarModel();
            $scar = $scarModel->getWithDetails($scar_id);
            
            if (!$scar) {
                return $this->failNotFound('SCAR item not found');
            }
            
            // Generate simple PDF using Dompdf
            $pdf = new \Dompdf\Dompdf();
            $html = '<h2>SCAR Form</h2>' .
                '<b>Description:</b> ' . htmlspecialchars($scar['description']) . '<br>' .
                '<b>Unit:</b> ' . htmlspecialchars($scar['unit']) . '<br>' .
                '<b>Quantity Defective:</b> ' . htmlspecialchars($scar['quantity_defective']) . '<br>' .
                '<b>Remarks:</b> ' . htmlspecialchars($scar['remarks']) . '<br>';
            $pdf->loadHtml($html);
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();
            return $this->response->setHeader('Content-Type', 'application/pdf')->setBody($pdf->output());
        } catch (\Exception $e) {
            log_message('error', 'Preview SCAR PDF error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate SCAR PDF.');
        }
    }

    // POST /receiving/iar/proceed-next-step/{iar_id}
    public function proceedToNextStep($iar_id) {
        try {
            $iarModel = new InspectionAcceptanceModel();
            $result = $iarModel->proceedToIssuance($iar_id);
            
            if (!$result) {
                return $this->failNotFound('IAR not found');
            }
            
            if (is_array($result) && isset($result['error'])) {
                return $this->fail($result['error'], 422);
            }
            
            return $this->respond(['message' => 'RIS Request status updated to Issuance_of_Items.']);
        } catch (\Exception $e) {
            log_message('error', 'Proceed To Next Step error: ' . $e->getMessage());
            return $this->failServerError('Failed to proceed to next step.');
        }
    }

    // POST /receiving/iar/scar/mark-issued/{scar_id}
    public function markScarIssued($scar_id) {
        try {
            $scarModel = new InspectionScarModel();
            $scar = $scarModel->find($scar_id);
            
            if (!$scar) {
                return $this->failNotFound('SCAR item not found');
            }
            
            $scarModel->markAsIssued($scar_id);
            return $this->respond(['message' => 'SCAR status updated to Issued.']);
        } catch (\Exception $e) {
            log_message('error', 'Mark SCAR Issued error: ' . $e->getMessage());
            return $this->failServerError('Failed to mark SCAR as issued.');
        }
    }
}