<?php
namespace App\Models;
use CodeIgniter\Model;

class RpcppeModel extends Model
{
    protected $table = 'rpcppe';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'fund_cluster', 'as_of_date', 'prepared_by', 'noted_by', 'approved_by'
    ];
    protected $useTimestamps = true;

    /**
     * Get RPCPPE details for PDF generation
     */
    public function getForPdf($id)
    {
        return $this->find($id);
    }
}
