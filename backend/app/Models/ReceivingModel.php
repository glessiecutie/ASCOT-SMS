<?php namespace App\Models;

use CodeIgniter\Model;

class ReceivingModel extends Model
{
    protected $table      = 'receiving_reports';
    protected $primaryKey = 'id';
    protected $allowedFields = ['pr_id', 'iar_number', 'supplier_name', 'date_received', 'inspection_status', 'inspected_by', 'accepted_by'];
}