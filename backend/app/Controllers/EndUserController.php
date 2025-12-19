<?php
namespace App\Controllers;

use App\Models\RequestModel;
use App\Models\RequestItemModel;
use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

/**
 * Submit a Property Transfer Request (PTR)
 * POST /ascotinventory/api/v1/enduser/request-ptr
 * Body: { item_id, recipient_id }
 */
class EndUserController extends ResourceController
{
    use ResponseTrait;

    protected $requestModel;
    protected $requestItemModel;

    public function __construct()
    {
        $this->requestModel = new RequestModel();
        $this->requestItemModel = new RequestItemModel();
    }

    public function requestPtr()
    {
        $data = $this->request->getJSON();
        if (!$data || !isset($data->item_id) || !isset($data->recipient_id)) {
            return $this->failValidationErrors(['item_id and recipient_id are required']);
        }

        // Save PTR request (minimal, assumes PropertyTransferRequests model/table exists)
        $ptrModel = new \App\Models\PropertyTransferRequestsModel();
        $save = $ptrModel->insert([
            'item_id' => $data->item_id ?? null,
            'ptr_no' => $data->ptr_no ?? null,
            'fund_cluster' => $data->fund_cluster_id ?? null,
            'from_user_id' => $data->from_user_id ?? null,
            'to_user_id' => $data->to_end_user_id ?? $data->recipient_id ?? null,
            'date' => $data->date ?? null,
            'transfer_type' => $data->transfer_type ?? null,
            'transfer_type_others' => $data->transfer_type_others ?? null,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if ($save) {
            return $this->respondCreated(['message' => 'PTR request submitted successfully.']);
        } else {
            return $this->failServerError('Failed to submit PTR request.');
        }
    }

    /**
     * Get all accounted/released items for the logged-in end user
     * GET /enduser/accounted-items
     */
    public function accountedItems()
    {
        // Try to get user ID from auth service, fallback to query param
        $userId = null;
        if (function_exists('service') && service('auth')) {
            $userId = service('auth')->getUserId();
        }
        if (!$userId) {
            $userId = $this->request->getGet('user_id');
        }
        if (!$userId) {
            return $this->failUnauthorized('User not authenticated');
        }

        // Get all requests for this user that are marked as issued
        $requests = $this->requestModel->where('user_id', $userId)
            ->whereIn('status', ['Items_Issued', 'Documents_Issued', 'Sent_to_Budget', 'Received_by_Budget', 'Completed'])
            ->findAll();

        $result = [];
        $icsItemModel = new \App\Models\IcsItemModel();
        $parItemModel = new \App\Models\ParItemModel();

        foreach ($requests as $req) {
            $items = $this->requestItemModel->getByRequestId($req['id']);
            foreach ($items as $item) {
                // Try to get ICS/PAR item details for property_number, date_acquired, etc.
                $ics = $icsItemModel->where('item_id', $item['id'])->first();
                $par = $parItemModel->where('item_id', $item['id'])->first();

                $property_number = $ics['property_number'] ?? $par['property_number'] ?? null;
                $date_acquired = $par['date_acquired'] ?? null;
                $unit_cost = $item['actual_unit_cost'] ?? $item['estimated_unit_cost'] ?? $ics['unit_value'] ?? $par['amount'] ?? 0;
                $quantity = $item['quantity_requested'] ?? 0;
                $total_cost = $unit_cost * $quantity;

                $result[] = [
                    'id' => $item['id'],
                    'property_number' => $property_number,
                    'description' => $item['description'],
                    'quantity' => $quantity,
                    'unit' => $item['unit'],
                    'unit_cost' => $unit_cost,
                    'total_cost' => $total_cost,
                    'date_acquired' => $date_acquired,
                    'ris_number' => $req['ris_number'],
                    'status' => $req['status'],
                    'purpose' => $req['purpose'],
                    'issued_at' => $req['updated_at'],
                    'office_id' => $req['office_id'] ?? null,
                    'fund_cluster' => $req['fund_cluster'] ?? null,
                ];
            }
        }

        return $this->respond($result);
    }
}
