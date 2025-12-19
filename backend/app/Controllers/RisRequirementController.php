<?php
namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\RisRequirementModel;

class RisRequirementController extends ResourceController
{
    /**
     * GET /ascotinventory/api/v1/ris-requirements/view/{id}
     * Streams the requirement file (PDF or other) for a given ris_requirements.id
     */
    public function view($id)
    {
        $model = new RisRequirementModel();
        $requirement = $model->find($id);
        if (!$requirement) {
            return $this->failNotFound('Requirement not found.');
        }
        $filePath = WRITEPATH . 'uploads/ris_requirements/' . $requirement['filename'];
        if (!is_file($filePath)) {
            return $this->failNotFound('File not found.');
        }
        $mimeType = mime_content_type($filePath);
        return $this->response
            ->setContentType($mimeType)
            ->setHeader('Content-Disposition', 'inline; filename="' . $requirement['filename'] . '"')
            ->setBody(file_get_contents($filePath));
    }
}
