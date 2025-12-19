<?php
namespace App\Models;
use CodeIgniter\Model;

class PropertyTransferRequestsModel extends Model
{
    protected $table = 'property_transfer_requests';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'item_id',
        'ptr_no',
        'fund_cluster',
        'from_user_id',
        'to_user_id',
        'date',
        'transfer_type',
        'transfer_type_others',
        'status',
        'created_at',
        'updated_at'
    ];
    public $timestamps = false;
}