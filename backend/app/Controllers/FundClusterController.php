<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\FundClusterModel;

class FundClusterController extends ResourceController {
    // GET /ascotinventory/api/v1/fund-clusters
    public function list() {
        $model = new FundClusterModel();
        $rows = $model->findAll();
        return $this->respond($rows);
    }

    // POST /ascotinventory/api/v1/fund-clusters/create
    public function create() {
        $model = new FundClusterModel();
        $data = json_decode($this->request->getBody());
        $name = isset($data->name) ? $data->name : null;
        if (!isset($name) || empty(trim($name))) {
            return $this->respond(['error' => 'Fund cluster name is required.'], 400);
        }
        $id = $model->insert(['name' => trim($name)]);
        if ($id) {
            return $this->respondCreated(['id' => $id, 'name' => $name]);
        }
        return $this->respond(['error' => 'Failed to create fund cluster.'], 500);
    }

    // POST /ascotinventory/api/v1/fund-clusters/update/{id}
    public function update($id = null) {
        $model = new FundClusterModel();
        $data = json_decode($this->request->getBody());
        $name = isset($data->name) ? $data->name : null;
        if (!isset($name) || empty(trim($name))) {
            return $this->respond(['error' => 'Fund cluster name is required.'], 400);
        }
        $updated = $model->update($id, ['name' => trim($name)]);
        if ($updated) {
            return $this->respond(['id' => $id, 'name' => $name]);
        }
        return $this->respond(['error' => 'Failed to update fund cluster.'], 500);
    }

    // POST /ascotinventory/api/v1/fund-clusters/delete/{id}
    public function delete($id = null) {
        $model = new FundClusterModel();
        $deleted = $model->delete($id);
        if ($deleted) {
            return $this->respondDeleted(['id' => $id]);
        }
        return $this->failServerError('Failed to delete fund cluster.');
    }
}
