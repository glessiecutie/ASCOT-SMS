<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\OfficeModel;

class OfficeController extends ResourceController {

    // GET /ascotinventory/api/v1/offices/list
    public function list() {
        $officeModel = new OfficeModel();
        $offices = $officeModel->findAll();
        
        return $this->respond($offices);
    }

    // POST /ascotinventory/api/v1/offices/create
    public function create() {
        $officeModel = new OfficeModel();
        $data = json_decode($this->request->getBody());
        $name = isset($data->name) ? $data->name : null;
        if (!isset($name) || empty(trim($name))) {
            return $this->respond(['error' => 'Office name is required.'], 400);
        }
        $id = $officeModel->insert(['name' => trim($name)]);
        if ($id) {
            return $this->respondCreated(['id' => $id, 'name' => $name]);
        }
        return $this->respond(['error' => 'Failed to create office.'], 500);
    }

    // POST /ascotinventory/api/v1/offices/update/{id}
    public function update($id = null) {
        $officeModel = new OfficeModel();
        $data = json_decode($this->request->getBody());
        $name = isset($data->name) ? $data->name : null;
        if (!isset($name) || empty(trim($name))) {
            return $this->respond(['error' => 'Office name is required.'], 400);
        }
        $updated = $officeModel->update($id, ['name' => trim($name)]);
        if ($updated) {
            return $this->respond(['id' => $id, 'name' => $name]);
        }
        return $this->respond(['error' => 'Failed to update office.'], 500);
    }

    // POST /ascotinventory/api/v1/offices/delete/{id}
    public function delete($id = null) {
        $officeModel = new OfficeModel();
        $deleted = $officeModel->delete($id);
        if ($deleted) {
            return $this->respondDeleted(['id' => $id]);
        }
        return $this->failServerError('Failed to delete office.');
    }
}