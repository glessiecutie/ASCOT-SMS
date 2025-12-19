<?php namespace App\Models;

use CodeIgniter\Model;

class DisposalModel extends Model
{
    protected $table      = 'disposal_reports';
    protected $primaryKey = 'id';
    protected $allowedFields = ['iirup_number', 'wmr_number', 'report_date', 'disposal_method', 'disposal_approved_by', 'certified_inspection_by'];
}