<?php
namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Dompdf\Dompdf;
use App\Models\RequestModel;
use App\Models\RequestItemModel;
use App\Models\InventoryMasterModel;

class PropertyTagController extends ResourceController {
    
    /**
     * API: GET /api/v1/property-tag/{id}
     * Returns property tag details for scanned QR code
     */
    public function getPropertyTag($id = null)
    {
        if (!$id) {
            return $this->failValidationError('Missing property tag ID');
        }
        $propertyTagModel = new \App\Models\PropertyTagModel();
        $item = $propertyTagModel->getPropertyTagDetails($id);
        if (!$item) {
            return $this->failNotFound('Property tag not found');
        }
        return $this->respond($item);
    }
    
    /**
     * Get requests with issued documents (ICS/PAR) ready for property tag generation
     * GET /inventory/property/issued-documents
     */
    public function getIssuedDocuments()
    {
        try {
            $docType = $this->request->getGet('doc_type') ?? 'ICS,PAR';
            $docTypes = explode(',', $docType);
            
            $propertyTagModel = new \App\Models\PropertyTagModel();
            $documents = [];
            
            // Get ICS documents
            if (in_array('ICS', $docTypes)) {
                $icsDocuments = $propertyTagModel->getIcsIssuedDocuments();
                
                foreach ($icsDocuments as $doc) {
                    $documents[] = [
                        'id' => $doc['request_id'],
                        'document_id' => $doc['id'],
                        'document_type' => 'ICS',
                        'document_number' => $doc['document_number'],
                        'accountable_person' => $doc['accountable_person'],
                        'office_name' => $doc['office_name'],
                        'date' => $doc['date'],
                        'items_count' => (int)$doc['items_count'],
                        'tags_generated' => (int)$doc['tagged_items'] > 0,
                        'tags_generated_date' => (int)$doc['tagged_items'] > 0 ? $doc['date'] : null,
                        'ris_number' => $doc['ris_number']
                    ];
                }
            }
            
            // Get PAR documents
            if (in_array('PAR', $docTypes)) {
                $parDocuments = $propertyTagModel->getParIssuedDocuments();
                
                foreach ($parDocuments as $doc) {
                    $documents[] = [
                        'id' => $doc['request_id'],
                        'document_id' => $doc['id'],
                        'document_type' => 'PAR',
                        'document_number' => $doc['document_number'],
                        'accountable_person' => $doc['accountable_person'],
                        'office_name' => $doc['office_name'],
                        'date' => $doc['date'],
                        'items_count' => (int)$doc['items_count'],
                        'tags_generated' => (int)$doc['tagged_items'] > 0,
                        'tags_generated_date' => (int)$doc['tagged_items'] > 0 ? $doc['date'] : null,
                        'ris_number' => $doc['ris_number']
                    ];
                }
            }
            
            return $this->respond($documents);
        } catch (\Exception $e) {
            log_message('error', '[PropertyTagController::getIssuedDocuments] ' . $e->getMessage());
            return $this->failServerError('Failed to fetch issued documents: ' . $e->getMessage());
        }
    }
    
    /**
     * Get ICS items for a specific request
     * GET /inventory/property/ics-items/{request_id}
     */
    public function getIcsItems($requestId)
    {
        try {
            $propertyTagModel = new \App\Models\PropertyTagModel();
            $icsItems = $propertyTagModel->getIcsItemsForTagging($requestId);
            
            return $this->respond($icsItems);
        } catch (\Exception $e) {
            log_message('error', '[PropertyTagController::getIcsItems] ' . $e->getMessage());
            return $this->failServerError('Failed to fetch ICS items: ' . $e->getMessage());
        }
    }
    
    /**
     * Get PAR items for a specific request
     * GET /inventory/property/par-items/{request_id}
     */
    public function getParItems($requestId)
    {
        try {
            $propertyTagModel = new \App\Models\PropertyTagModel();
            $parItems = $propertyTagModel->getParItemsForTagging($requestId);
            
            return $this->respond($parItems);
        } catch (\Exception $e) {
            log_message('error', '[PropertyTagController::getParItems] ' . $e->getMessage());
            return $this->failServerError('Failed to fetch PAR items: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate property tags for ICS/PAR items
     * POST /inventory/property/generate
     */
    public function generatePropertyTags()
    {
        try {
            $data = $this->request->getJSON(true);

            // Frontend sends 'documents' array with request IDs
            $documents = isset($data['documents']) ? $data['documents'] : [];
            
            if (empty($documents)) {
                return $this->fail('Missing required field: documents');
            }
            
            $propertyTagModel = new \App\Models\PropertyTagModel();
            
            $updatedRequests = [];
            $hasExistingTags = false;
            
            // Process each document (request)
            foreach ($documents as $doc) {
                $requestId = $doc['id'] ?? null;
                
                // Skip if there are already generated tags for this request
                $existingTags = $propertyTagModel->where('request_id', $requestId)->first();

                if ($existingTags) {
                    $hasExistingTags = true;
                    $updatedRequests[] = $requestId;
                    continue;
                }
                if (!$requestId) {
                    continue;
                }
                
                $result = $propertyTagModel->generateTagsForRequest($requestId);
                
                if ($result) {
                    $updatedRequests[] = $requestId;
                }
            }
            
            if (empty($updatedRequests) && !$hasExistingTags) {
                return $this->failServerError('Failed to generate property tags');
            }
            
            return $this->respond([
                'message' => 'Property tags generated successfully',
                'updated_requests' => $updatedRequests,
                'count' => count($updatedRequests)
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[PropertyTagController::generatePropertyTags] ' . $e->getMessage());
            return $this->failServerError('Failed to generate property tags: ' . $e->getMessage());
        }
    }
    
    /**
     * Print property tags as PDF
     * GET /inventory/property/print/{request_ids}?includeQRCode=true&includeBarcode=true&includeLogo=true&size=2.5x1.5&layout=3
     */
    public function printPropertyTags($requestIds)
    {
        try {
            // Handle comma-separated request IDs
            $ids = explode(',', $requestIds);
            
            
            // Get config from query parameters
            $config = [
                'includeQRCode' => $this->request->getGet('includeQRCode') === 'true',
                'includeBarcode' => $this->request->getGet('includeBarcode') === 'true',
                'includeLogo' => $this->request->getGet('includeLogo') === 'true',
                'size' => $this->request->getGet('size') ?? '2.5" x 1.5"',
                'layout' => $this->request->getGet('layout') ?? '2 columns'
            ];
            
            $propertyTagModel = new \App\Models\PropertyTagModel();
            $rawTags = $propertyTagModel->getTagsForPrinting($ids);

           

            // Expand tags by quantity (ICS: quantity_requested, PAR: quantity_accepted)
            $allTags = [];
            foreach ($rawTags as $tag) {
                $qty = 1;
                if ($tag['type'] === 'ICS' && isset($tag['quantity_requested'])) {
                    $qty = (int)$tag['quantity_requested'];
                } elseif ($tag['type'] === 'PAR' && isset($tag['quantity_accepted'])) {
                    $qty = (int)$tag['quantity_accepted'];
                } elseif (isset($tag['quantity'])) {
                    $qty = (int)$tag['quantity'];
                }
                for ($i = 0; $i < $qty; $i++) {
                    $allTags[] = [
                        'property_number' => $tag['property_number'],
                        'description' => $tag['description'],
                        'office' => $tag['office'],
                        'custodian' => $tag['custodian'],
                        'date' => $tag['date'],
                        'type' => $tag['type'] ?? '',
                    ];
                }
            }

            if (empty($allTags)) {
                return $this->fail('No property tags found for the specified requests');
            }

            // Generate PDF with property tags
            $html = $this->generateTagsPDF($allTags, $config);
            
            $dompdf = new Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            $filename = 'property_tags_' . date('Ymd_His') . '.pdf';
            
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
                ->setBody($dompdf->output());
                
        } catch (\Exception $e) {
            log_message('error', '[PropertyTagController::printPropertyTags] ' . $e->getMessage());
            return $this->failServerError('Failed to print property tags: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate HTML for property tags PDF
     */
    private function generateTagsPDF($tags, $config = [])
    {
        //  echo "<pre>"; // Preserve formatting
        //     print_r($tags);
        //     echo "</pre>";
        //      exit;
        $includeQRCode = $config['includeQRCode'] ?? false;
        $includeBarcode = $config['includeBarcode'] ?? false;
        $includeLogo = $config['includeLogo'] ?? false;
        
        $html = '<style>
            @page { margin: 10mm; }
            body { font-family: Arial, sans-serif; font-size: 8pt; }
            table.tag-table { width: 100%; border-collapse: separate; border-spacing: 8px; }
            td.tag-cell { vertical-align: top; width: 33%; }
            .tag { border:2px solid #000; padding:2mm; min-height:38mm; background:#fff; margin-bottom:8px; }
            .tag-header-row {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                margin-bottom: 1mm;
            }
            .tag-logo {
                width: 50px;
                height: 50px;
                margin: 0 auto 2mm auto;
                display: block;
            }
            .tag-header {
                position: relative;
                font-weight: bold;
                font-size: 9pt;
                width: 100%;
            }
            .tag-content { width: 100%; }
            .tag-field { margin: 0.5mm 0; font-size: 7pt; line-height: 1.2; }
            .tag-label { font-weight: bold; }
            .tag-code { text-align: center; margin-top: 4mm; }
            .tag-code img { max-width: 45px; max-height: 45px; }
            .barcode { font-family: "Libre Barcode 128", monospace; font-size: 24pt; text-align: center; letter-spacing: 0; }
        </style>';

        $tagsPerRow = 3;
        $totalTags = count($tags);
        $html .= '<table class="tag-table">';
        for ($i = 0; $i < $totalTags; $i += $tagsPerRow) {
            $html .= '<tr>';
            for ($j = 0; $j < $tagsPerRow; $j++) {
                $idx = $i + $j;
                if ($idx < $totalTags) {
                    $tag = $tags[$idx];
                    $html .= '<td class="tag-cell"><div class="tag">';
                    // if ($includeLogo) {
                    //     $logoPath = FCPATH . '/images/ASCT_logo.png';
                    //     $logoData = base64_encode(file_get_contents($logoPath));
                    //     $html .= '<img src="data:image/png;base64,' . $logoData . '" class="tag-logo" alt="Logo" />';
                    //     // $html .= '<img src="'. base_url('/images/ASCT_logo.png') .'" class="tag-logo" alt="Logo" />';
                    // }
                    // $html .= '<div class="tag-header">ASCOT PROPERTY TAG</div>';
                    $html .= '<table class="tag-header-table" style="width:100%; margin-bottom:1mm;"><tr>';
                    $html .= '<td style="width:50%; text-align:center; vertical-align:middle;">';
                    if ($includeLogo) {
                        $logoPath = FCPATH . '/images/ASCT_logo.png';
                        $logoData = base64_encode(file_get_contents($logoPath));
                        $html .= '<img src="data:image/png;base64,' . $logoData . '" class="tag-logo" alt="Logo" />';
                    }
                    $html .= '</td>';
                    $html .= '<td style="width:50%; text-align:left; vertical-align:middle;">';
                    $html .= '<div class="tag-header">ASCOT PROPERTY TAG</div>';
                    $html .= '</td>';
                    $html .= '</tr></table>';
                    $html .= '<div class="tag-content">';
                    $html .= '<div class="tag-field"><span class="tag-label">Property No:</span> ' . htmlspecialchars($tag['property_number']) . '</div>';
                    $html .= '<div class="tag-field"><span class="tag-label">Date:</span> ' . htmlspecialchars($tag['date']) . '</div>';
                    $html .= '</div>';
                    if ($includeQRCode) {
                        try {
                            // QR code links to the scan page with property_number as id
                            $frontendUrl = 'http://localhost:9000/property/scan/id=' . urlencode($tag['property_number']);
                            $qrData = $frontendUrl;
                            $writer = new \Endroid\QrCode\Writer\PngWriter();
                            $qrCode = new \Endroid\QrCode\QrCode($qrData);
                            $result = $writer->write($qrCode);
                            $dataUri = $result->getDataUri();
                            $html .= '<div class="tag-code"><img src="' . $dataUri . '" style="width:45px;height:45px;" /></div>';
                        } catch (\Exception $e) {
                            log_message('error', '[PropertyTagController] QR generation failed: ' . $e->getMessage());
                            $html .= '<div class="tag-code" style="font-size:6pt;">QR: ' . htmlspecialchars($tag['property_number']) . '</div>';
                        }
                    } elseif ($includeBarcode) {
                        $html .= '<div class="tag-code"><div class="barcode">*' . htmlspecialchars($tag['property_number']) . '*</div></div>';
                    }
                    $html .= '</div></td>';
                } else {
                    $html .= '<td class="tag-cell"></td>';
                }
            }
            $html .= '</tr>';
        }
        $html .= '</table>';
        return $html;
    }
    
    // GET /inventory/property/requests
    public function requests() {
        $requestModel = new RequestModel();
        $requests = $requestModel->whereIn('status', ['Issuance_of_Items', 'Budget_allocated'])->findAll();
        return $this->respond($requests);
    }

    // GET /inventory/property/tags/{request_id}
    public function tags($request_id) {
        $itemModel = new RequestItemModel();
        $inventoryModel = new InventoryMasterModel();
        $items = $itemModel->where('request_id', $request_id)->findAll();
        $tags = [];
        foreach ($items as $item) {
            $inventory = $inventoryModel->where('description', $item['description'])->first();
                $qty = min($item['quantity_requested'], $inventory['total_stock'] ?? 0);
                for ($i = 0; $i < $qty; $i++) {
                    $qrData = json_encode([
                        'id' => $item['id'],
                        'desc' => $item['description'],
                        'unit' => $item['unit'],
                        'property_no' => $item['property_no'] ?? '',
                    ]);
                    $builder = new \Endroid\QrCode\Builder\Builder();
                    $result = $builder->build(
                        writer: new PngWriter(),
                        data: $qrData,
                        size: 120
                    );
                    $tags[] = [
                        'id' => $item['id'],
                        'category' => $item['category'] ?? '',
                        'details' => $item['description'],
                        'unit' => $item['unit'],
                        'qty' => 1,
                        'location' => $item['location'] ?? '',
                        'property_no' => $item['property_no'] ?? '',
                        'accountable_person' => $item['accountable_person'] ?? '',
                        'date_inventory' => date('Y-m-d'),
                        'qrCode' => 'data:image/png;base64,' . base64_encode($result->getString()),
                    ];
                }
        }
        return $this->respond($tags);
    }

    // GET /inventory/property/tags/pdf/{request_id}
    public function tagsPdf($request_id) {
        $itemModel = new RequestItemModel();
        $inventoryModel = new InventoryMasterModel();
        $items = $itemModel->where('request_id', $request_id)->findAll();
        $tags = [];
        foreach ($items as $item) {
            $inventory = $inventoryModel->where('description', $item['description'])->first();
            $qty = min($item['quantity_requested'], $inventory['total_stock'] ?? 0);
            for ($i = 0; $i < $qty; $i++) {
                $qrData = json_encode([
                    'id' => $item['id'],
                    'desc' => $item['description'],
                    'unit' => $item['unit'],
                    'property_no' => $item['property_no'] ?? '',
                ]);
                    $builder = new \Endroid\QrCode\Builder\Builder();
                    $result = $builder->build(
                        writer: new PngWriter(),
                        data: $qrData,
                        size: 120
                    );
                    $tags[] = [
                        'id' => $item['id'],
                        'category' => $item['category'] ?? '',
                        'details' => $item['description'],
                        'unit' => $item['unit'],
                        'qty' => 1,
                        'location' => $item['location'] ?? '',
                        'property_no' => $item['property_no'] ?? '',
                        'accountable_person' => $item['accountable_person'] ?? '',
                        'date_inventory' => date('Y-m-d'),
                        'qrCode' => 'data:image/png;base64,' . base64_encode($result->getString()),
                    ];
            }
        }
        // Generate PDF with 2 columns per page, 5 tags per column
        $html = '<style>
            table { width: 100%; border-collapse: separate; border-spacing: 8px; }
            td { vertical-align: top; width: 48%; }
            .tag { border:1px solid #333; padding:8px; min-height:180px; background:#fff; }
        </style>';
        $tagsPerRow = 2;
        $tagsPerPage = 10;
        $totalTags = count($tags);
        for ($i = 0; $i < $totalTags; $i += $tagsPerPage) {
            $html .= '<table>';
            for ($j = 0; $j < $tagsPerPage; $j += $tagsPerRow) {
                $html .= '<tr>';
                for ($k = 0; $k < $tagsPerRow; $k++) {
                    $idx = $i + $j + $k;
                    if ($idx < $totalTags) {
                        $tag = $tags[$idx];
                        $html .= '<td><div class="tag">';
                        $html .= '<div><b>ASCOT PROPERTY</b></div>';
                        $html .= '<div><b>Category:</b> ' . $tag['category'] . '</div>';
                        $html .= '<div><b>Details:</b> ' . $tag['details'] . '</div>';
                        $html .= '<div><b>Property No:</b> ' . $tag['property_no'] . '</div>';
                        $html .= '<div><b>Accountable Person:</b> ' . $tag['accountable_person'] . '</div>';
                        $html .= '<div><b>Date of Inventory:</b> ' . $tag['date_inventory'] . '</div>';
                        $html .= '<div><b>Signature:</b> ____________________</div>';
                        $html .= '<div><img src="' . $tag['qrCode'] . '" style="width:80px;" /></div>';
                        $html .= '</div></td>';
                    } else {
                        $html .= '<td></td>';
                    }
                }
                $html .= '</tr>';
            }
            $html .= '</table><div style="page-break-after:always;"></div>';
        }
        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $filename = 'property_tags_' . $request_id . '_' . date('Ymd') . '.pdf';
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }
}
