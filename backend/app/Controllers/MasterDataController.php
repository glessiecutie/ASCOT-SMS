<?php namespace App\Controllers;
use CodeIgniter\RESTful\ResourceController;
use App\Models\OfficeModel;
use App\Models\FundClusterModel; // NEW IMPORT

class MasterDataController extends ResourceController {

    protected $officeModel;
    protected $fundClusterModel;

    public function __construct()
    {
        $this->officeModel = new OfficeModel();
        $this->fundClusterModel = new FundClusterModel(); // Initialize new Model
    }

    // GET /ascotinventory/api/v1/masterdata/offices/list
    public function listOffices() {
        // Fallback to global $_GET if getGet/getVar are not available
        $division = isset($_GET['division']) ? $_GET['division'] : null;
        if ($division) {
            $offices = $this->officeModel->where('division', $division)->findAll();
        } else {
            $offices = $this->officeModel->findAll();
        }
        return $this->respond($offices);
    }
    
    // NEW API FUNCTION: GET /ascotinventory/api/v1/masterdata/funds/list
    public function listFunds() {
        $funds = $this->fundClusterModel->findAll();
        
        return $this->respond($funds);
    }
}