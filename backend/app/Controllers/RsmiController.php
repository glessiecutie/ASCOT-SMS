<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\RsmiModel;
use App\Models\RequestModel;
use App\Models\InventoryMasterModel;

class RsmiController extends ResourceController {
        // GET /ascotinventory/api/v1/inventory/rsmi/pdf/{rsmi_number}
        public function getRsmiPdf($rsmi_number) {
            $rsmiModel = new RsmiModel();
            $rsmi = $rsmiModel->where('rsmi_number', $rsmi_number)->first();
            if (!$rsmi) {
                return $this->failNotFound('RSMI not found.');
            }
            $pdfPath = WRITEPATH . 'reports/rsmi_' . $rsmi_number . '.pdf';
            if (!is_file($pdfPath)) {
                // Regenerate PDF using Dompdf
                $html = '<h2>Report of Supplies and Materials Issued</h2>';
                $html .= '<p>RSMI No.: ' . $rsmi_number . '</p>';
                $html .= '<table border="1" cellpadding="4" cellspacing="0"><thead><tr><th>Description</th><th>Qty</th></tr></thead><tbody>';
                $items = [];
                if (method_exists($rsmiModel, 'getItemsForRsmi')) {
                    $items = $rsmiModel->getItemsForRsmi($rsmi['id']);
                }
                foreach ($items as $item) {
                    $html .= '<tr><td>' . ($item['description'] ?? $item['item_id']) . '</td><td>' . $item['quantity_to_issue'] . '</td></tr>';
                }
                $html .= '</tbody></table>';
                $html .= '<p>Issued by: ' . $rsmi['issued_by'] . ' | Received by: ' . $rsmi['received_by'] . '</p>';

                $dompdf = new \Dompdf\Dompdf();
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                file_put_contents($pdfPath, $dompdf->output());
                $rsmiModel->update($rsmi['id'], ['pdf_path' => $pdfPath]);
            }
            $baseUrl = base_url();
            return $this->respond(['pdf_url' => $baseUrl . '/writable/reports/rsmi_' . $rsmi_number . '.pdf']);
        }

        // POST /ascotinventory/api/v1/inventory/rsmi/generate-pdf/{rsmi_number}
        public function generateRsmiPdf($rsmi_number) {
            $rsmiModel = new RsmiModel();
            $rsmi = $rsmiModel->where('rsmi_number', $rsmi_number)->first();
            if (!$rsmi) {
                return $this->failNotFound('RSMI not found.');
            }
            $pdfPath = WRITEPATH . 'reports/rsmi_' . $rsmi_number . '.pdf';
            $html = '<h2>Report of Supplies and Materials Issued</h2>';
            $html .= '<p>RSMI No.: ' . $rsmi_number . '</p>';
            $html .= '<table border="1" cellpadding="4" cellspacing="0"><thead><tr><th>Description</th><th>Qty</th></tr></thead><tbody>';
            $items = [];
            if (method_exists($rsmiModel, 'getItemsForRsmi')) {
                $items = $rsmiModel->getItemsForRsmi($rsmi['id']);
            }
            foreach ($items as $item) {
                $html .= '<tr><td>' . ($item['description'] ?? $item['item_id']) . '</td><td>' . $item['quantity_to_issue'] . '</td></tr>';
            }
            $html .= '</tbody></table>';
            $html .= '<p>Issued by: ' . $rsmi['issued_by'] . ' | Received by: ' . $rsmi['received_by'] . '</p>';

            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            file_put_contents($pdfPath, $dompdf->output());
            $rsmiModel->update($rsmi['id'], ['pdf_path' => $pdfPath]);
            $baseUrl = base_url();
            return $this->respond(['pdf_url' => $baseUrl . '/writable/reports/rsmi_' . $rsmi_number . '.pdf']);
        }
    
    // POST /ascotinventory/api/v1/inventory/rsmi/issue
    public function issueRsmi() {
        try {
            $json = $this->request->getJSON();
            
            $rsmiModel = new RsmiModel();
            
            // Prepare RSMI data
            $rsmiData = [
                'ris_id'        => $json->ris_id,
                'rsmi_number'   => $json->rsmi_number,
                'issued_by'     => $json->issued_by_user_id, 
                'received_by'   => $json->received_by_user_id,
            ];

            // Create RSMI and update inventory in transaction
            $rsmiId = $rsmiModel->createAndIssue($rsmiData, $json->items);

            if (!$rsmiId) {
                return $this->fail('Failed to create RSMI and update inventory', 500);
            }

            // Generate PDF using Dompdf
            try {
                $pdfPath = WRITEPATH . 'reports/rsmi_' . $json->rsmi_number . '.pdf';
                $html = '<h2>Report of Supplies and Materials Issued</h2>';
                $html .= '<p>RSMI No.: ' . $json->rsmi_number . '</p>';
                $html .= '<table border="1" cellpadding="4" cellspacing="0"><thead><tr><th>Description</th><th>Qty</th></tr></thead><tbody>';
                foreach ($json->items as $item) {
                    $html .= '<tr><td>' . ($item->description ?? $item->item_id) . '</td><td>' . $item->quantity_to_issue . '</td></tr>';
                }
                $html .= '</tbody></table>';
                $html .= '<p>Issued by: ' . $json->issued_by_user_id . ' | Received by: ' . $json->received_by_user_id . '</p>';

                $dompdf = new \Dompdf\Dompdf();
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                file_put_contents($pdfPath, $dompdf->output());
                $rsmiModel->update($rsmiId, ['pdf_path' => $pdfPath]);
            } catch (\Exception $e) {
                log_message('error', '[RsmiController::issueRsmi] PDF generation failed: ' . $e->getMessage());
            }

            return $this->respondCreated(['message' => 'RSMI Submitted, Supplies Issued, and PDF Generated.', 'id' => $rsmiId]);
        } catch (\Exception $e) {
            log_message('error', '[RsmiController::issueRsmi] ' . $e->getMessage());
            return $this->fail('Failed to issue RSMI: ' . $e->getMessage(), 500);
        }
    }
    
    // GET /ascotinventory/api/v1/inventory/rsmi/by-ris/{ris_id}
    public function getRsmiByRis($ris_id) {
        $rsmiModel = new RsmiModel();
        $rsmi = $rsmiModel->where('ris_id', $ris_id)->first();
        if (!$rsmi) {
            return $this->failNotFound('No RSMI found for this RIS ID.');
        }
        // Return only relevant fields
        return $this->respond([
            'id' => $rsmi['id'],
            'ris_id' => $rsmi['ris_id'],
            'rsmi_number' => $rsmi['rsmi_number'],
            'issued_by' => $rsmi['issued_by'],
            'received_by' => $rsmi['received_by'],
            'issued_date' => $rsmi['issued_date'],
            'pdf_path' => $rsmi['pdf_path'],
        ]);
    }
}