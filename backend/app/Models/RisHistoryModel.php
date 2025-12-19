<?php

namespace App\Models;

use App\Models\BaseModel;

class RisHistoryModel extends BaseModel
{
    protected $table = 'ris_history';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false; // Don't soft delete history
    protected $enableAuditLog = false; // Don't audit the audit

    protected $allowedFields = [
        'request_id',
        'from_status',
        'to_status',
        'action_by',
        'action_type',
        'remarks',
        'metadata',
        'ip_address',
        'user_agent'
    ];

    protected $useTimestamps = false; // We manage created_at manually

    protected $validationRules = [
        'request_id' => 'required|integer',
        'to_status' => 'required|max_length[50]',
        'action_by' => 'required|integer',
        'action_type' => 'required|in_list[STATUS_CHANGE,VALIDATION,APPROVAL,DECLINE,ISSUANCE,TRANSFER,COMPLETION,ARCHIVE,RESTORE,EDIT]',
        'remarks' => 'max_length[5000]'
    ];

    /**
     * Log a RIS action/movement
     * 
     * @param int $requestId RIS request ID
     * @param string|null $fromStatus Previous status
     * @param string $toStatus New status
     * @param int $actionBy User ID performing action
     * @param string $actionType Type of action
     * @param string|null $remarks Action remarks (REQUIRED for DECLINE)
     * @param array|null $metadata Additional metadata
     * @return bool|int Insert ID or false
     */
    public static function logAction(
        int $requestId,
        ?string $fromStatus,
        string $toStatus,
        int $actionBy,
        string $actionType = 'STATUS_CHANGE',
        ?string $remarks = null,
        ?array $metadata = null
    ) {
        $model = new self();
        
        // Get request for IP and user agent
        $request = service('request');
        
        $data = [
            'request_id' => $requestId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'action_by' => $actionBy,
            'action_type' => $actionType,
            'remarks' => $remarks,
            'metadata' => $metadata ? json_encode($metadata) : null,
            'ip_address' => $request->getIPAddress(),
            'user_agent' => $request->getUserAgent()->__toString(),
            'created_at' => date('Y-m-d H:i:s')
        ];

        // Validate remarks required for decline/negative actions
        if (in_array($actionType, ['DECLINE']) && empty($remarks)) {
            log_message('error', 'RIS History: Remarks required for DECLINE action on request ' . $requestId);
            return false;
        }

        return $model->insert($data);
    }

    /**
     * Get complete history for a RIS request
     * 
     * @param int $requestId RIS request ID
     * @param int $limit Maximum records to return
     * @return array History records ordered by newest first
     */
    public function getRequestHistory(int $requestId, int $limit = 100): array
    {
        return $this->select('ris_history.*, users.full_name as action_by_name, users.role as action_by_role')
                    ->join('users', 'users.id = ris_history.action_by', 'left')
                    ->where('ris_history.request_id', $requestId)
                    ->orderBy('ris_history.created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get history with timeline format (suitable for UI display)
     * 
     * @param int $requestId RIS request ID
     * @return array Formatted timeline entries
     */
    public function getRequestTimeline(int $requestId): array
    {
        $history = $this->getRequestHistory($requestId);
        
        $timeline = [];
        foreach ($history as $entry) {
            $timeline[] = [
                'id' => $entry['id'],
                'timestamp' => $entry['created_at'],
                'action' => $entry['action_type'],
                'from_status' => $entry['from_status'],
                'to_status' => $entry['to_status'],
                'actor' => [
                    'id' => $entry['action_by'],
                    'name' => $entry['action_by_name'],
                    'role' => $entry['action_by_role']
                ],
                'remarks' => $entry['remarks'],
                'metadata' => $entry['metadata'] ? json_decode($entry['metadata'], true) : null,
                'ip_address' => $entry['ip_address']
            ];
        }
        
        return $timeline;
    }

    /**
     * Get all actions by a specific user
     * 
     * @param int $userId User ID
     * @param int $limit Maximum records
     * @return array User's action history
     */
    public function getUserActions(int $userId, int $limit = 50): array
    {
        return $this->select('ris_history.*, requests.ris_number')
                    ->join('requests', 'requests.id = ris_history.request_id', 'left')
                    ->where('ris_history.action_by', $userId)
                    ->orderBy('ris_history.created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get all declined requests with reasons
     * 
     * @param int $limit Maximum records
     * @return array Declined requests
     */
    public function getDeclinedRequests(int $limit = 50): array
    {
        return $this->select('ris_history.*, requests.ris_number, requests.purpose, users.full_name as declined_by_name')
                    ->join('requests', 'requests.id = ris_history.request_id', 'left')
                    ->join('users', 'users.id = ris_history.action_by', 'left')
                    ->where('ris_history.action_type', 'DECLINE')
                    ->orderBy('ris_history.created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get statistics for a date range
     * 
     * @param string $startDate Start date (Y-m-d)
     * @param string $endDate End date (Y-m-d)
     * @return array Statistics
     */
    public function getStatistics(string $startDate, string $endDate): array
    {
        $db = \Config\Database::connect();
        
        return [
            'total_actions' => $this->where('created_at >=', $startDate)
                                    ->where('created_at <=', $endDate)
                                    ->countAllResults(),
            'by_action_type' => $db->table($this->table)
                                    ->select('action_type, COUNT(*) as count')
                                    ->where('created_at >=', $startDate)
                                    ->where('created_at <=', $endDate)
                                    ->groupBy('action_type')
                                    ->get()->getResultArray(),
            'unique_requests' => $db->table($this->table)
                                     ->distinct()
                                     ->select('request_id')
                                     ->where('created_at >=', $startDate)
                                     ->where('created_at <=', $endDate)
                                     ->countAllResults(),
            'active_users' => $db->table($this->table)
                                  ->distinct()
                                  ->select('action_by')
                                  ->where('created_at >=', $startDate)
                                  ->where('created_at <=', $endDate)
                                  ->countAllResults()
        ];
    }

    /**
     * Get current status of a request from history
     * 
     * @param int $requestId RIS request ID
     * @return array|null Latest history entry
     */
    public function getCurrentStatus(int $requestId): ?array
    {
        return $this->where('request_id', $requestId)
                    ->orderBy('created_at', 'DESC')
                    ->first();
    }

    /**
     * Get requests that haven't moved in X days
     * 
     * @param int $daysStuck Number of days
     * @param int $limit Maximum records
     * @return array Stuck requests
     */
    public function getStuckRequests(int $daysStuck = 7, int $limit = 50): array
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysStuck} days"));
        
        $sql = "
            SELECT rh1.*, r.ris_number, r.purpose, r.status as current_status
            FROM ris_history rh1
            INNER JOIN requests r ON r.id = rh1.request_id
            WHERE rh1.created_at < ?
                AND NOT EXISTS (
                    SELECT 1 FROM ris_history rh2
                    WHERE rh2.request_id = rh1.request_id
                        AND rh2.created_at > rh1.created_at
                )
                AND r.status NOT IN ('Completed', 'Declined')
            ORDER BY rh1.created_at ASC
            LIMIT ?
        ";
        
        return $this->db->query($sql, [$cutoffDate, $limit])->getResultArray();
    }

    /**
     * Check if remarks are required for action type
     * 
     * @param string $actionType Action type
     * @return bool True if remarks required
     */
    public static function requiresRemarks(string $actionType): bool
    {
        return in_array($actionType, ['DECLINE']);
    }
}
