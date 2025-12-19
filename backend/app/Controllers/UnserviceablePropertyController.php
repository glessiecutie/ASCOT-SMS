<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class UnserviceablePropertyController extends ResourceController
{
    use ResponseTrait;

    protected $unserviceablePropertyModel;

    public function __construct()
    {
        $this->unserviceablePropertyModel = new \App\Models\UnserviceablePropertyModel();
    }

    /**
     * Get unserviceable property items
     * GET /unserviceable-property/items
     */
    public function getUnserviceableItems()
    {
        try {
            $filter = $this->request->getGet('filter') ?? 'pending';
            
            $result = $this->unserviceablePropertyModel->getUnserviceableItems($filter);
            
            return $this->respond($result);
        } catch (\Exception $e) {
            log_message('error', '[UnserviceablePropertyController::getUnserviceableItems] ' . $e->getMessage());
            return $this->failServerError('Failed to fetch unserviceable items: ' . $e->getMessage());
        }
    }

    /**
     * Generate IIRUP report
     * POST /unserviceable-property/iirup/generate
     */
    public function generateIIRUP()
    {
        try {
            $data = $this->request->getJSON(true);
            
            if (empty($data['header']) || empty($data['items'])) {
                return $this->fail('Missing required fields: header, items');
            }

            $result = $this->unserviceablePropertyModel->generateIIRUP($data);

            return $this->respond([
                'message' => 'IIRUP report generated successfully',
                'iirup_id' => $result['iirup_id']
            ], 200);

        } catch (\Exception $e) {
            log_message('error', '[UnserviceablePropertyController::generateIIRUP] ' . $e->getMessage());
            return $this->failServerError('Failed to generate IIRUP: ' . $e->getMessage());
        }
    }

    /**
     * Generate WMR report
     * POST /unserviceable-property/wmr/generate
     */
    public function generateWMR()
    {
        try {
            $data = $this->request->getJSON(true);
            
            if (empty($data['header']) || empty($data['items'])) {
                return $this->fail('Missing required fields: header, items');
            }

            $result = $this->unserviceablePropertyModel->generateWMR($data);

            return $this->respond([
                'message' => 'WMR report generated successfully',
                'wmr_id' => $result['wmr_id']
            ], 200);

        } catch (\Exception $e) {
            log_message('error', '[UnserviceablePropertyController::generateWMR] ' . $e->getMessage());
            return $this->failServerError('Failed to generate WMR: ' . $e->getMessage());
        }
    }

    /**
     * View IIRUP PDF
     * GET /unserviceable-property/iirup/pdf/{id}
     */
    public function viewIIRUPPDF($iirupId)
    {
        try {
            // Get IIRUP data
            $details = $this->unserviceablePropertyModel->getIIRUPDetails($iirupId);
            
            if (!$details) {
                return $this->failNotFound('IIRUP not found');
            }

            // Generate PDF
            $pdf = new \Dompdf\Dompdf();
            $pdf->setPaper('A4', 'landscape');

            $html = $this->generateIIRUPHTML($details['iirup'], $details['items']);
            $pdf->loadHtml($html);
            $pdf->render();

            return $this->response
                ->setContentType('application/pdf')
                ->setBody($pdf->output());

        } catch (\Exception $e) {
            log_message('error', '[UnserviceablePropertyController::viewIIRUPPDF] ' . $e->getMessage());
            return $this->failServerError('Failed to generate IIRUP PDF: ' . $e->getMessage());
        }
    }

    /**
     * View WMR PDF
     * GET /unserviceable-property/wmr/pdf/{id}
     */
    public function viewWMRPDF($wmrId)
    {
        try {
            // Get WMR data
            $details = $this->unserviceablePropertyModel->getWMRDetails($wmrId);
            
            if (!$details) {
                return $this->failNotFound('WMR not found');
            }

            // Generate PDF
            $pdf = new \Dompdf\Dompdf();
            $pdf->setPaper('A4', 'portrait');

            $html = $this->generateWMRHTML($details['wmr'], $details['items']);
            $pdf->loadHtml($html);
            $pdf->render();

            return $this->response
                ->setContentType('application/pdf')
                ->setBody($pdf->output());

        } catch (\Exception $e) {
            log_message('error', '[UnserviceablePropertyController::viewWMRPDF] ' . $e->getMessage());
            return $this->failServerError('Failed to generate WMR PDF: ' . $e->getMessage());
        }
    }

    /**
     * Generate IIRUP HTML for PDF
     */
    private function generateIIRUPHTML($iirup, $items)
    {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>IIRUP - Inventory and Inspection Report of Unserviceable Property</title>
            <style>
                @page { margin: 15mm; }
                body { font-family: Arial, sans-serif; font-size: 10pt; }
                .header { text-align: center; margin-bottom: 10mm; }
                .title { font-size: 12pt; font-weight: bold; margin-top: 5mm; }
                table { width: 100%; border-collapse: collapse; margin-top: 5mm; }
                th, td { border: 1px solid #000; padding: 3px; text-align: left; }
                th { background-color: #f0f0f0; font-weight: bold; font-size: 9pt; }
                td { font-size: 9pt; }
                .text-right { text-align: right; }
                .text-center { text-align: center; }
                .signatures { margin-top: 10mm; }
                .signature-section { display: inline-block; width: 48%; margin-top: 20mm; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="title">INVENTORY AND INSPECTION REPORT OF UNSERVICEABLE PROPERTY</div>
                <div>As at December 31, 2' . substr($iirup['report_date'], 2, 2) . '_</div>
            </div>

            <div style="margin-bottom: 5mm;">
                <strong>Entity Name: ' . htmlspecialchars($iirup['entity_name']) . '</strong>
                <span style="float: right;"><strong>Fund Cluster:</strong> ' . htmlspecialchars($iirup['fund_cluster'] ?? '') . '</span>
            </div>

            <div style="margin-bottom: 5mm;">
                <em>(Name of Accountable Officer)</em> <strong>' . htmlspecialchars($iirup['accountable_officer_name']) . '</strong><br>
                <em>(Designation)</em> <strong>' . htmlspecialchars($iirup['accountable_officer_designation'] ?? '') . '</strong><br>
                <em>(Station)</em> <strong>' . htmlspecialchars($iirup['station'] ?? '') . '</strong>
            </div>

            <table>
                <thead>
                    <tr>
                        <th colspan="4">INVENTORY</th>
                        <th colspan="7">INSPECTION and DISPOSAL</th>
                    </tr>
                    <tr>
                        <th>Date<br>Acquired</th>
                        <th>Particulars/Articles</th>
                        <th>Property<br>No</th>
                        <th>Qty</th>
                        <th>Unit<br>Cost</th>
                        <th>Total<br>Cost</th>
                        <th>Accumulated<br>Depreciation</th>
                        <th>Carrying<br>Amount</th>
                        <th>Remarks</th>
                        <th colspan="4">DISPOSAL</th>
                        <th>Appraised<br>Value</th>
                    </tr>
                    <tr>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th>Sale</th>
                        <th>Transfer</th>
                        <th>Destruction</th>
                        <th>Others</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>';

        $totalCost = 0;
        $totalDepreciation = 0;
        $totalCarrying = 0;
        $totalAppraised = 0;

        foreach ($items as $item) {
            $totalCost += $item['total_cost'];
            $totalDepreciation += $item['accumulated_depreciation'];
            $totalCarrying += $item['carrying_amount'];
            $totalAppraised += $item['appraised_value'];

            $disposalChecks = [
                'Sale' => $item['disposal_method'] === 'Sale' ? '✓' : '',
                'Transfer' => $item['disposal_method'] === 'Transfer' ? '✓' : '',
                'Destruction' => $item['disposal_method'] === 'Destruction' ? '✓' : '',
                'Others' => !in_array($item['disposal_method'], ['Sale', 'Transfer', 'Destruction']) ? '✓' : ''
            ];

            $html .= '
                    <tr>
                        <td class="text-center">' . htmlspecialchars($item['date_acquired']) . '</td>
                        <td>' . htmlspecialchars($item['description']) . '</td>
                        <td class="text-center">' . htmlspecialchars($item['property_number']) . '</td>
                        <td class="text-center">' . $item['quantity'] . '</td>
                        <td class="text-right">' . number_format($item['unit_cost'], 2) . '</td>
                        <td class="text-right">' . number_format($item['total_cost'], 2) . '</td>
                        <td class="text-right">' . number_format($item['accumulated_depreciation'], 2) . '</td>
                        <td class="text-right">' . number_format($item['carrying_amount'], 2) . '</td>
                        <td>' . htmlspecialchars($item['remarks'] ?? '') . '</td>
                        <td class="text-center">' . $disposalChecks['Sale'] . '</td>
                        <td class="text-center">' . $disposalChecks['Transfer'] . '</td>
                        <td class="text-center">' . $disposalChecks['Destruction'] . '</td>
                        <td class="text-center">' . $disposalChecks['Others'] . '</td>
                        <td class="text-right">' . number_format($item['appraised_value'], 2) . '</td>
                    </tr>';
        }

        $html .= '
                    <tr>
                        <td colspan="5" class="text-right"><strong>TOTAL</strong></td>
                        <td class="text-right"><strong>' . number_format($totalCost, 2) . '</strong></td>
                        <td class="text-right"><strong>' . number_format($totalDepreciation, 2) . '</strong></td>
                        <td class="text-right"><strong>' . number_format($totalCarrying, 2) . '</strong></td>
                        <td colspan="5"></td>
                        <td class="text-right"><strong>' . number_format($totalAppraised, 2) . '</strong></td>
                    </tr>
                </tbody>
            </table>

            <div class="signatures">
                <div class="signature-section">
                    I HEREBY request inspection and disposition pursuant to Section 79 of PD 1445 of the property enumerated above.<br><br>
                    Requested by:<br><br><br>
                    _________________________________<br>
                    (Signature over Printed Name of Authorized Official)
                </div>
                <div class="signature-section" style="float: right;">
                    I CERTIFY that I have inspected each and every article enumerated in this report, and that the disposition made thereof was, in my judgment, the best for the public interest.<br><br><br>
                    _________________________________<br>
                    (Signature over Printed Name of Inspection Officer)<br><br><br>
                    _________________________________<br>
                    (Signature over Printed Name of Witness)
                </div>
            </div>
        </body>
        </html>';

        return $html;
    }

    /**
     * Generate WMR HTML for PDF
     */
    private function generateWMRHTML($wmr, $items)
    {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>WASTE MATERIALS REPORT</title>
            <style>
                @page { margin: 15mm; }
                body { font-family: Arial, sans-serif; font-size: 11pt; }
                .header { text-align: center; margin-bottom: 10mm; }
                .title { font-size: 14pt; font-weight: bold; margin-bottom: 10mm; }
                table { width: 100%; border-collapse: collapse; margin-top: 5mm; }
                th, td { border: 1px solid #000; padding: 5px; text-align: left; }
                th { background-color: #f0f0f0; font-weight: bold; }
                .text-center { text-align: center; }
                .signatures { margin-top: 15mm; }
                .signature-section { margin-top: 10mm; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="title">WASTE MATERIALS REPORT</div>
            </div>

            <div style="margin-bottom: 5mm;">
                <strong>Entity Name: ' . htmlspecialchars($wmr['entity_name']) . '</strong>
                <span style="float: right;"><strong>Fund Cluster:</strong> ' . htmlspecialchars($wmr['fund_cluster']) . '</span>
            </div>

            <div style="margin-bottom: 5mm;">
                <strong>Place of Storage:</strong> ' . htmlspecialchars($wmr['place_of_storage']) . '
                <span style="float: right;"><strong>Date:</strong> ' . date('F d, Y', strtotime($wmr['report_date'])) . '</span>
            </div>

            <div style="margin-bottom: 10mm;">
                <strong>ITEMS FOR DISPOSAL</strong>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 30px">Item</th>
                        <th style="width: 80px">Quantity</th>
                        <th style="width: 80px">Unit</th>
                        <th>Description</th>
                        <th colspan="3">Record of Sales<br>Official Receipt</th>
                    </tr>
                    <tr>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th>No.</th>
                        <th>Date</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>';

        $itemNum = 1;
        foreach ($items as $item) {
            $html .= '
                    <tr>
                        <td class="text-center">' . $itemNum++ . '</td>
                        <td class="text-center">' . $item['quantity'] . '</td>
                        <td class="text-center">' . htmlspecialchars($item['unit']) . '</td>
                        <td>' . htmlspecialchars($item['description']) . '</td>
                        <td>' . htmlspecialchars($item['receipt_no'] ?? '') . '</td>
                        <td>' . ($item['receipt_date'] ? date('m/d/Y', strtotime($item['receipt_date'])) : '') . '</td>
                        <td>' . ($item['receipt_amount'] ? number_format($item['receipt_amount'], 2) : '0') . '</td>
                    </tr>';
        }

        $html .= '
                    <tr>
                        <td colspan="4" class="text-center"><strong>TOTAL</strong></td>
                        <td colspan="3"></td>
                    </tr>
                </tbody>
            </table>

            <div class="signatures">
                <div class="signature-section">
                    <table style="border: none;">
                        <tr>
                            <td style="border: none; width: 50%;">
                                Certified Correct:<br><br><br>
                                <strong>' . htmlspecialchars($wmr['certified_correct_by']) . '</strong><br>
                                Signature over Printed Name of Supply and/or<br>
                                Property Custodian
                            </td>
                            <td style="border: none; width: 50%;">
                                Disposal Approved:<br><br><br>
                                <strong>' . htmlspecialchars($wmr['disposal_approved_by']) . '</strong><br>
                                Signature over Printed Name of Head of Agency/Entity<br>
                                or his/her Authorized Representative
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="signature-section">
                    <div style="border: 2px solid #000; padding: 10px; margin-top: 10mm;">
                        <div style="text-align: center; font-weight: bold; margin-bottom: 5mm;">CERTIFICATE OF INSPECTION</div>
                        <div style="margin-bottom: 5mm;">
                            I hereby certify that the property enumerated above was disposed of as follows:
                        </div>
                        <div style="margin-left: 20mm; margin-bottom: 5mm;">
                            Item <u>' . ($wmr['disposal_type'] === 'Destroyed' ? 'ii' : '____') . '</u> ' . htmlspecialchars($wmr['disposal_type']) . '
                        </div>
                        <table style="border: none; margin-top: 10mm;">
                            <tr>
                                <td style="border: none; width: 50%;">
                                    Certified Correct:<br><br><br>
                                    <strong>' . htmlspecialchars($wmr['certified_correct_inspection']) . '</strong><br>
                                    Signature ove Printed Name of<br>
                                    Inspection Officer
                                </td>
                                <td style="border: none; width: 50%;">
                                    Witness:<br><br><br>
                                    <strong>' . htmlspecialchars($wmr['witness']) . '</strong><br>
                                    Signature over Printed Name of Witness
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </body>
        </html>';

        return $html;
    }
}
