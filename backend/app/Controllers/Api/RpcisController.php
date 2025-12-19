<?php
namespace App\Controllers\Api;
use App\Models\RpcisModel;
use App\Models\RpciItemsModel;
use CodeIgniter\RESTful\ResourceController;
use Dompdf\Dompdf;

class RpcisController extends ResourceController
{
    public function create()
    {
        $data = $this->request->getJSON(true);
        $rpciModel = new RpcisModel();
        $rpciId = $rpciModel->insert($data['report']);

        $itemsModel = new RpciItemsModel();
        foreach ($data['items'] as $item) {
            $item['rpci_id'] = $rpciId;
            $itemsModel->insert($item);
        }
        return $this->respondCreated(['rpci_id' => $rpciId]);
    }

    public function show($id = null)
    {
        $rpciModel = new RpcisModel();
        $itemsModel = new RpciItemsModel();
        $report = $rpciModel->find($id);
        if (!$report) {
            return $this->failNotFound("RPCI report not found.");
        }
        $items = $itemsModel->where('rpci_id', $id)->findAll();
        return $this->respond(['report' => $report, 'items' => $items]);
    }

    public function list()
    {
        $rpciModel = new RpcisModel();
        $reports = $rpciModel->findAll();
        return $this->respond($reports);
    }

    public function viewPdf($id = null)
    {
        $rpciModel = new RpcisModel();
        
        // Get RPCI details with items
        $data = $rpciModel->getRpciWithItems($id);

        if (!$data) {
            return $this->failNotFound("RPCI report not found.");
        }

        // Load Dompdf with options
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $dompdf = new Dompdf($options);

        // Build HTML for the PDF using the template
        $html = view('pdf/rpci_template', [
            'rpci' => $data['rpci'],
            'items' => $data['items']
        ]);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $stockCardNo = $data['rpci']['stock_card_no'] ?? $id;
        
        // Stream the PDF
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="RPCI_' . $stockCardNo . '.pdf"')
            ->setBody($dompdf->output());
    }
}
