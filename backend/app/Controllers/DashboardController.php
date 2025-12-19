<?php namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\PrModel;
use App\Models\InventoryMasterModel;
use App\Models\DisposalModel;
use App\Models\RequestModel;

class DashboardController extends ResourceController
{
    public function stats()
    {
        $inventoryModel = new InventoryMasterModel();
        $disposalModel = new DisposalModel();
        $requestModel = new RequestModel();

        // $pendingApprovals = $prModel->where('status', 'PR_Created')->countAllResults();
        $readyToIssue = $inventoryModel->where('total_stock >', 0)->countAllResults();
        $disposalReports = $disposalModel->countAllResults();

        $userId = $_GET['user_id'] ?? null;
        $myRequests = 0;
        $myRequestsTotal = 0;
        $declinedRequests = 0;
        $declinedRequestsTotal = 0;
        $completedRequests = 0;
        $completedRequestsTotal = 0;
        $prPending = 0;
        $inspectionPending = 0;
        $documentsPending = 0;
        $pendingRequests = 0;
        $pendingRequestsTotal = 0;
        $inProgressRequests = 0;
        $inProgressRequestsTotal = 0;
        $itemModel = new \App\Models\RequestItemModel();
        $requests = $requestModel->where('user_id', $userId)->findAll();
        // print_r($requests);
        // exit;
        $myRequests = sizeof($requests);
        $myRequestsTotal = 0;
        foreach ($requests as $r) {
            $items = $itemModel->where('request_id', $r['id'])->findAll();
            $total = array_sum(array_map(function($item) {
                return floatval($item['estimated_unit_cost'] ?? 0) * floatval($item['quantity_requested'] ?? 0);
            }, $items));
            $myRequestsTotal += $total;
        }

        // Pending Requests (statuses: Pending, Pending_Approval, Submitted)
        $inspectionPendingStatuses = ['For_Inspection'];
        $inspectionPending = $requestModel->whereIn('status', $inspectionPendingStatuses)->findAll();
        $inspectionPending = count($inspectionPending);

        $pendingApprovalsStatuses = ['PR_Created'];
        $pendingApprovals = $requestModel->whereIn('status', $pendingApprovalsStatuses)->findAll();
        $pendingApprovals = count($pendingApprovals);

        $prPendingStatuses = ['Validated'];
        $prPending = $requestModel->whereIn('status', $prPendingStatuses)->findAll();
        $prPending = count($prPending);

        $documentsPendingStatuses = ['Awaiting_Delivery'];
        $documentsPending = $requestModel->whereIn('status', $documentsPendingStatuses)->findAll();
        $documentsPending = count($documentsPending);
            
        $pendingStatuses = ['Pending', 'Pending_Approval', 'Submitted'];
        $pending = $requestModel->where('user_id', $userId)
            ->whereIn('status', $pendingStatuses)
            ->findAll();
        $pendingRequests = count($pending);
        $pendingRequestsTotal = 0;
        foreach ($pending as $r) {
            $items = $itemModel->where('request_id', $r['id'])->findAll();
            $total = array_sum(array_map(function($item) {
                return floatval($item['estimated_unit_cost'] ?? 0) * floatval($item['quantity_requested'] ?? 0);
            }, $items));
            $pendingRequestsTotal += $total;
        }

        // In Progress Requests (statuses: For_Inspection, For_Validation, For_Processing, Processing, Validated, Approved, For_Issuance)
        $inProgressStatuses = ['For_Inspection', 'For_Validation', 'For_Processing', 'Processing', 'Validated', 'Approved', 'For_Issuance'];
        $inProgress = $requestModel->where('user_id', $userId)
            ->whereIn('status', $inProgressStatuses)
            ->findAll();
        $inProgressRequests = count($inProgress);
        $inProgressRequestsTotal = 0;
        foreach ($inProgress as $r) {
            $items = $itemModel->where('request_id', $r['id'])->findAll();
            $total = array_sum(array_map(function($item) {
                return floatval($item['estimated_unit_cost'] ?? 0) * floatval($item['quantity_requested'] ?? 0);
            }, $items));
            $inProgressRequestsTotal += $total;
        }

        $declined = $requestModel->where('user_id', $userId)
            ->whereIn('status', ['Declined_Cost_High', 'Rejected'])
            ->findAll();
        $declinedRequests = count($declined);
        $declinedRequestsTotal = 0;
        foreach ($declined as $r) {
            $items = $itemModel->where('request_id', $r['id'])->findAll();
            $total = array_sum(array_map(function($item) {
                return floatval($item['estimated_unit_cost'] ?? 0) * floatval($item['quantity_requested'] ?? 0);
            }, $items));
            $declinedRequestsTotal += $total;
        }

        $completed = $requestModel->where('user_id', $userId)
            ->whereIn('status', ['Completed', 'Submitted_to_Budget', 'Received_by_Budget'])
            ->findAll();
        $completedRequests = count($completed);
        $completedRequestsTotal = 0;
        foreach ($completed as $r) {
            $items = $itemModel->where('request_id', $r['id'])->findAll();
            $total = array_sum(array_map(function($item) {
                return floatval($item['estimated_unit_cost'] ?? 0) * floatval($item['quantity_requested'] ?? 0);
            }, $items));
            $completedRequestsTotal += $total;
        }

        // Debug logging for dashboard stats
        log_message('debug', 'Dashboard stats: user_id=' . ($userId ?? 'none'));
        if ($userId) {
            log_message('debug', 'All requests: ' . json_encode($requests));
            log_message('debug', 'Declined requests: ' . json_encode($declined));
            log_message('debug', 'Completed requests: ' . json_encode($completed));
            log_message('debug', 'myRequestsTotal=' . $myRequestsTotal . ', declinedRequestsTotal=' . $declinedRequestsTotal . ', completedRequestsTotal=' . $completedRequestsTotal);
        }

        return $this->respond([
            'pendingApprovals' => $pendingApprovals,
            'readyToIssue' => $readyToIssue,
            'disposalReports' => $disposalReports,
            'myRequests' => $myRequests,
            'myRequestsTotal' => $myRequestsTotal,
            'prPending' => $prPending,
            'documentsPending' => $documentsPending,
            'inspectionPending' => $inspectionPending,
            'pendingRequests' => $pendingRequests,
            'pendingRequestsTotal' => $pendingRequestsTotal,
            'inProgressRequests' => $inProgressRequests,
            'inProgressRequestsTotal' => $inProgressRequestsTotal,
            'declinedRequests' => $declinedRequests,
            'declinedRequestsTotal' => $declinedRequestsTotal,
            'completedRequests' => $completedRequests,
            'completedRequestsTotal' => $completedRequestsTotal
        ]);
    }

    public function pendingApprovals() {
        $prModel = new PrModel();
        $prs = $prModel->where('status', 'Pending')->findAll();
        return $this->respond($prs);
    }
    public function readyToIssue() {
        $inventoryModel = new InventoryMasterModel();
        $items = $inventoryModel->where('total_stock >', 0)->findAll();
        return $this->respond($items);
    }
    public function budgetApproval() {
        // Budget allocations endpoint removed (table/model no longer exists)
        return $this->respond([]);
    }
    public function disposalReports() {
        $disposalModel = new DisposalModel();
        $reports = $disposalModel->findAll();
        return $this->respond($reports);
    }
    public function myRequests() {
        $userId = $_GET['user_id'] ?? null;
        $requestModel = new RequestModel();
        if ($userId) {
            $requests = $requestModel->where('user_id', $userId)->findAll();
            return $this->respond($requests);
        }
        return $this->respond([]);
    }
    public function declinedRequests() {
        $userId = $_GET['user_id'] ?? null;
        $requestModel = new RequestModel();
        if ($userId) {
            $declined = $requestModel->where('user_id', $userId)
                ->whereIn('status', ['Declined_Cost_High', 'Rejected'])
                ->findAll();
            return $this->respond($declined);
        }
        return $this->respond([]);
    }
    public function completedRequests() {
        $userId = $_GET['user_id'] ?? null;
        $requestModel = new RequestModel();
        if ($userId) {
            $completed = $requestModel->where('user_id', $userId)
                ->whereIn('status', ['Completed', 'Submitted_to_Budget'])
                ->findAll();
            return $this->respond($completed);
        }
        return $this->respond([]);
    }
}
