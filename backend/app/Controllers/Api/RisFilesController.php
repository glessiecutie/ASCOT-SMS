<?php
namespace App\Controllers\Api;
use CodeIgniter\RESTful\ResourceController;
use App\Models\RisFilesModel;

class RisFilesController extends ResourceController
{
    protected $modelName = 'App\Models\RisFilesModel';
    protected $format    = 'json';

    // GET /requests/ris/files/{ris_id}
    public function show($ris_id = null)
    {
        if (!$ris_id) {
            return $this->failValidationError('RIS ID is required');
        }
        $files = $this->model->where('ris_id', $ris_id)->findAll();
        // Add file URL for frontend download
        foreach ($files as &$file) {
            $file['url'] = base_url('uploads/ris_requirements/' . $file['filename']);
        }
        return $this->respond($files);
    }

    // GET /requests/ris/files/download/{filename}
    public function download($filename = null)
    {
        if (!$filename) {
            return $this->failValidationError('Filename is required');
        }
        $filePath = WRITEPATH . 'uploads/ris_requirements/' . $filename;
        if (!file_exists($filePath)) {
            return $this->failNotFound('File not found');
        }
        return $this->response->download($filePath, null);
    }
}
