<?php namespace App\Models;

use CodeIgniter\Model;

class BudgetAllocationModel extends Model
{
    protected $table      = 'budget_allocations';
    protected $primaryKey = 'id';
    protected $allowedFields = ['ris_number', 'amount', 'purpose', 'status'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
}
