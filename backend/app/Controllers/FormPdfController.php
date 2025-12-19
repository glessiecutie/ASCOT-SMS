<?php namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Models\RequestModel;
use App\Models\RequestItemModel;
use App\Models\PurchaseRequestModel;
use App\Models\InspectionAcceptanceModel;
use App\Models\InspectionItemsModel;
use App\Models\RsmiModel;
use App\Models\RsmiItemsModel;
use App\Models\RpcisModel;
use App\Models\RpciItemsModel;
use App\Models\PropertySlipModel;
use App\Models\PropertySlipItemsModel;
use App\Models\PropertyTransferModel;
use App\Models\PropertyTransferItemsModel;
use App\Models\PropertyReturnSlipModel;
use App\Models\PropertyReturnSlipItemsModel;
use App\Models\RsepiModel;
use App\Models\RsepiItemModel;
use App\Models\RpcppeModel;
use App\Models\RpcppeItemsModel;

class FormPdfController extends ResourceController {
    
    protected $requestModel;
    protected $requestItemModel;
    protected $purchaseRequestModel;
    protected $inspectionAcceptanceModel;
    protected $inspectionItemsModel;
    protected $rsmiModel;
    protected $rsmiItemsModel;
    protected $rpcisModel;
    protected $rpciItemsModel;
    protected $propertySlipModel;
    protected $propertySlipItemsModel;
    protected $propertyTransferModel;
    protected $propertyTransferItemsModel;
    protected $propertyReturnSlipModel;
    protected $propertyReturnSlipItemsModel;
    protected $rsepiModel;
    protected $rsepiItemModel;
    protected $rpcppeModel;
    protected $rpcppeItemsModel;
    protected $parModel;

    public function __construct()
    {
        $this->requestModel = new RequestModel();
        $this->requestItemModel = new RequestItemModel();
        $this->purchaseRequestModel = new PurchaseRequestModel();
        $this->inspectionAcceptanceModel = new InspectionAcceptanceModel();
        $this->inspectionItemsModel = new InspectionItemsModel();
        $this->rsmiModel = new RsmiModel();
        $this->rsmiItemsModel = new RsmiItemsModel();
        $this->rpcisModel = new RpcisModel();
        $this->rpciItemsModel = new RpciItemsModel();
        $this->propertySlipModel = new PropertySlipModel();
        $this->propertySlipItemsModel = new PropertySlipItemsModel();
        $this->propertyTransferModel = new PropertyTransferModel();
        $this->propertyTransferItemsModel = new PropertyTransferItemsModel();
        $this->propertyReturnSlipModel = new PropertyReturnSlipModel();
        $this->propertyReturnSlipItemsModel = new PropertyReturnSlipItemsModel();
        $this->rsepiModel = new RsepiModel();
        $this->rsepiItemModel = new RsepiItemModel();
        $this->rpcppeModel = new RpcppeModel();
        $this->rpcppeItemsModel = new RpcppeItemsModel();
        $this->parModel = new \App\Models\ParModel();
    }
    /**
     * Get PAR details from property_acknowledgement_receipts table
     * @param int $id
     * @return array|null
     */
    protected function getParDetails($id)
    {
        // You can expand this join as needed for more details
        return $this->parModel
            ->select('property_acknowledgement_receipts.*, offices.name as office_name')
            ->join('offices', 'offices.id = property_acknowledgement_receipts.office_id', 'left')
            ->where('property_acknowledgement_receipts.id', $id)
            ->first();
    }

    /**
     * Get PAR items from request_items table using request_id from PAR
     * @param int $parId
     * @return array
     */
    protected function getParItems($parId)
    {
        $par = $this->parModel->find($parId);
        if (!$par || !isset($par['request_id'])) {
            return [];
        }
        return $this->requestItemModel->getByRequestId($par['request_id']);
    }

    /**
     * Main PDF generation endpoint
     * GET /ascotinventory/api/v1/forms/pdf/generate/{form-type}/{id}
     * 
     * Supported form types:
     * - ris, pr, iar, ics, rsmi, par, ptr, prs, rsepi, rpcppe, rpci
     */
    public function generate($formType = null, $id = null) {
        if (!$formType) {
            return $this->failValidationErrors(['Form type is required.']);
        }

        $validFormTypes = [
            'ris', 'pr', 'iar', 'ics', 'rsmi', 
            'par', 'ptr', 'prs', 'rsepi', 'rpcppe', 'rpci'
        ];

        if (!in_array(strtolower($formType), $validFormTypes)) {
            return $this->failValidationErrors(['Invalid form type.']);
        }

        $methodName = 'generate' . ucfirst(strtolower($formType)) . 'Pdf';
        
        if (method_exists($this, $methodName)) {
            return $this->$methodName($id);
        }

        return $this->failNotFound('Form generator not implemented yet.');
    }

    /**
     * RIS - Requisition and Issue Slip
     */
    protected function generateRisPdf($id) {
        try {
            // Get RIS details using model
            $ris = $this->requestModel->getForPdf($id);
            
            if (!$ris) {
                return $this->failNotFound('RIS not found.');
            }

            // Get items for this RIS using model
            $items = $this->requestItemModel->getByRequestId($id);
            
            $html = view('pdf/ris_template', [
                'ris' => $ris,
                'items' => $items
            ]);

            return $this->renderPdf($html, "RIS_{$ris['ris_number']}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'RIS PDF Generation Error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate RIS PDF: ' . $e->getMessage());
        }
    }

    /**
     * PR - Purchase Request
     */
    protected function generatePrPdf($id) {
        try {
            // Get PR details using model
            $pr = $this->purchaseRequestModel->getForPdf($id);
            
            if (!$pr) {
                return $this->failNotFound('PR not found.');
            }

            // Get items for this PR using model
            $items = $this->requestItemModel->getByRequestId($pr['request_id']);
            
            $html = view('pdf/pr_template', [
                'pr' => $pr,
                'items' => $items
            ]);

            return $this->renderPdf($html, "PR_{$pr['pr_number']}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'PR PDF Generation Error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate PR PDF: ' . $e->getMessage());
        }
    }

    /**
     * IAR - Inspection and Acceptance Report
     */
    protected function generateIarPdf($id) {
        try {
            $req = $this->requestModel->getRequestDetails($id);
            if (!$req) {
                return $this->failNotFound('IAR not found.');
            }

            $pr = $this->purchaseRequestModel->getRequestDetails($req['id']);
            
            // Try to get IAR by its own ID first
            $iar = $this->inspectionAcceptanceModel->getForPdf($pr['id']);
            $iarId = $iar ? $iar['id'] : null;
            // print_r($iar); exit;
            if (!$iar) {
                return $this->failNotFound('IAR not found.');
            }

            // Get items for this IAR using model
            $items = $this->inspectionItemsModel->getByIarId($iarId);

            $html = view('pdf/iar_template', [
                'iar' => $iar,
                'items' => $items
            ]);

            return $this->renderPdf($html, "IAR_{$iar['iar_number']}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'IAR PDF Generation Error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate IAR PDF: ' . $e->getMessage());
        }
    }

    /**
     * ICS - Inventory Custodian Slip
     */
    protected function generateIcsPdf($id) {
        try {
            // Get ICS details using model
            $ics = $this->propertySlipModel->getIcsForPdf($id);
            
            if (!$ics) {
                log_message('error', "ICS not found for ID: {$id}");
                return $this->failNotFound('ICS not found.');
            }

            // Get items using model
            $items = $this->propertySlipItemsModel->getByPropertySlipId($id);

            $html = view('pdf/ics_template', [
                'ics' => $ics,
                'items' => $items
            ]);
            
            return $this->renderPdf($html, "ICS_{$ics['ics_number']}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'ICS PDF generation error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate ICS PDF.');
        }
    }

    /**
     * RSMI - Report of Supplies and Materials Issued
     */
    protected function generateRsmiPdf($id) {
        try {
            // Get RSMI details using model
            $rsmi = $this->rsmiModel->getForPdf($id);
            
            if (!$rsmi) {
                return $this->failNotFound('RSMI not found.');
            }

            // Get items for this RSMI using model
            $items = $this->rsmiItemsModel->getByRsmiId($id);

            $html = view('pdf/rsmi_template', [
                'rsmi' => $rsmi,
                'items' => $items
            ]);
            
            // Use rsmi_no field name from database
            $rsmiNumber = $rsmi['rsmi_no'] ?? $id;
            return $this->renderPdf($html, "RSMI_{$rsmiNumber}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'RSMI PDF Generation Error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate RSMI PDF: ' . $e->getMessage());
        }
    }

    /**
     * PAR - Property Acknowledgment Receipt
     */
    protected function generateParPdf($id) {
        try {
            // Get PAR details using new function
            $par = $this->getParDetails($id);
            if (!$par) {
                log_message('error', "PAR not found for ID: {$id}");
                return $this->failNotFound('PAR not found.');
            }
            // Get items using new function
            $items = $this->requestItemModel->getByRequestId($par['request_id']);
            // Debug: log the $par array for troubleshooting
            log_message('debug', 'PAR data: ' . print_r($par, true));
            $filename = 'PAR_' . (!empty($par['par_number']) ? $par['par_number'] : $id) . '.pdf';
            $html = view('pdf/par_template', [
                'par' => $par,
                'items' => $items
            ]);
            return $this->renderPdf($html, $filename);
        } catch (\Exception $e) {
            log_message('error', 'PAR PDF generation error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate PAR PDF.');
        }
    }

    /**
     * PTR - Property Transfer Report
     */
    protected function generatePtrPdf($id) {
        try {
            // Get PTR details using model
            $ptr = $this->propertyTransferModel->getForPdf($id);
            
            if (!$ptr) {
                log_message('error', "PTR not found for ID: {$id}");
                return $this->failNotFound('PTR not found.');
            }

            // Get items using model
            $items = $this->propertyTransferItemsModel->getByTransferId($id);

            $html = view('pdf/ptr_template', [
                'ptr' => $ptr,
                'items' => $items
            ]);
            
            return $this->renderPdf($html, "PTR_{$ptr['ptr_number']}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'PTR PDF generation error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate PTR PDF.');
        }
    }

    /**
     * PRS - Property Return Slip
     */
    protected function generatePrsPdf($id) {
        try {
            // Get PRS details using model
            $prs = $this->propertyReturnSlipModel->getForPdf($id);
            
            if (!$prs) {
                log_message('error', "PRS not found for ID: {$id}");
                return $this->failNotFound('PRS not found.');
            }

            // Get items using model
            $items = $this->propertyReturnSlipItemsModel->getByPrsId($id);

            $html = view('pdf/prs_template', [
                'prs' => $prs,
                'items' => $items
            ]);
            
            return $this->renderPdf($html, "PRS_{$prs['prs_no']}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'PRS PDF generation error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate PRS PDF.');
        }
    }

    /**
     * RSEPI - Report of School Equipment Property Issued
     */
    protected function generateRsepiPdf($id) {
        try {
            // Get RSEPI details using model
            $rsepi = $this->rsepiModel->getForPdf($id);
            
            if (!$rsepi) {
                log_message('error', "RSEPI not found for ID: {$id}");
                return $this->failNotFound('RSEPI not found.');
            }

            // Get items using model
            $items = $this->rsepiItemModel->getByRsepiId($id);

            $html = view('pdf/rsepi_template', [
                'rsepi' => $rsepi,
                'items' => $items
            ]);
            
            return $this->renderPdf($html, "RSEPI_{$rsepi['serial_no']}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'RSEPI PDF generation error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate RSEPI PDF.');
        }
    }

    /**
     * RPCPPE - Report on Physical Count of Property, Plant and Equipment
     */
    protected function generateRpcppePdf($id) {
        try {
            // Get RPCPPE details using model
            $rpcppe = $this->rpcppeModel->getForPdf($id);
            
            if (!$rpcppe) {
                log_message('error', "RPCPPE not found for ID: {$id}");
                return $this->failNotFound('RPCPPE not found.');
            }

            // Get items using model
            $items = $this->rpcppeItemsModel->getByRpcppeId($id);

            $html = view('pdf/rpcppe_template', [
                'rpcppe' => $rpcppe,
                'items' => $items
            ]);
            
            return $this->renderPdf($html, "RPCPPE_{$rpcppe['as_of_date']}.pdf");
        } catch (\Exception $e) {
            log_message('error', 'RPCPPE PDF generation error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate RPCPPE PDF.');
        }
    }

    /**
     * RPCI - Report on Physical Count of Inventories
     */
    protected function generateRpciPdf($id) {
        try {
            // Get RPCI details using model
            $rpci = $this->rpcisModel->getForPdf($id);
            
            if (!$rpci) {
                log_message('error', "RPCI not found for ID: {$id}");
                return $this->failNotFound('RPCI not found.');
            }

            // Get items using model
            $items = $this->rpciItemsModel->getByRpciId($id);

            $html = view('pdf/rpci_template', [
                'rpci' => $rpci,
                'items' => $items
            ]);
            
            // Use rpci_no field name from database
            $rpciNumber = $rpci['rpci_no'] ?? $id;
            return $this->renderPdf($html, "RPCI_{$rpciNumber}.pdf", 'landscape');
        } catch (\Exception $e) {
            log_message('error', 'RPCI PDF generation error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate RPCI PDF.');
        }
    }

    /**
     * Helper method to render PDF
     * Creates fresh Dompdf instance to prevent memory leaks
     */
    protected function renderPdf($html, $filename, $orientation = 'portrait') {
        // Set reasonable limits
        set_time_limit(30); // 30 seconds max
        ini_set('memory_limit', '128M');
        
        // Create fresh Dompdf instance for each PDF to prevent memory accumulation
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('defaultFont', 'Arial');
        $options->set('chroot', FCPATH);
        $options->set('debugCss', false);
        $options->set('debugLayout', false);
        
        $dompdf = new Dompdf($options);
        
        try {
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', $orientation);
            $dompdf->render();
            
            $output = $dompdf->output();
            
            // Explicit cleanup
            unset($dompdf);
            
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
                ->setBody($output);
        } catch (\Exception $e) {
            // Cleanup on error
            unset($dompdf);
            log_message('error', 'PDF Generation Error: ' . $e->getMessage());
            return $this->failServerError('Failed to generate PDF: ' . $e->getMessage());
        }
    }

    /**
     * Preview endpoint - returns PDF inline for browser viewing
     * GET /ascotinventory/api/v1/forms/pdf/preview/{form-type}/{id}
     */
    public function preview($formType = null, $id = null) {
        return $this->generate($formType, $id);
    }

    /**
     * Download endpoint - forces download instead of inline display
     * GET /ascotinventory/api/v1/forms/pdf/download/{form-type}/{id}
     */
    public function download($formType = null, $id = null) {
        $response = $this->generate($formType, $id);
        
        // Change Content-Disposition to attachment
        $contentDisposition = $response->getHeaderLine('Content-Disposition');
        $newDisposition = str_replace('inline', 'attachment', $contentDisposition);
        
        return $response->setHeader('Content-Disposition', $newDisposition);
    }
}
