<?php namespace App\Models;

use CodeIgniter\Model;

class FundClusterModel extends Model
{
    protected $table      = 'fund_clusters';
    protected $primaryKey = 'id';
    protected $allowedFields = ['name'];
}