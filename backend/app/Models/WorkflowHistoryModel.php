<?php

namespace App\Models;

use App\Models\BaseModel;

class WorkflowHistoryModel extends BaseModel
{
    protected $table = 'workflow_history';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $enableAuditLog = false; // Don't audit the audit

    protected $allowedFields = [
        'workflow_id',
        'record_table',
        'record_id',
        'from_state_id',
        'to_state_id',
        'transition_id',
        'action_by',
        'action_reason',
        'action_date'
    ];

    protected $validationRules = [
        'workflow_id' => 'required|integer',
        'record_table' => 'required|max_length[100]',
        'record_id' => 'required|integer',
        'to_state_id' => 'required|integer',
        'action_by' => 'required|integer'
    ];

    protected $useTimestamps = false;

    /**
     * Log a workflow state change
     */
    public function logTransition(
        int $workflowId,
        string $recordTable,
        int $recordId,
        ?int $fromStateId,
        int $toStateId,
        int $actionBy,
        ?int $transitionId = null,
        ?string $reason = null
    ): bool {
        $data = [
            'workflow_id' => $workflowId,
            'record_table' => $recordTable,
            'record_id' => $recordId,
            'from_state_id' => $fromStateId,
            'to_state_id' => $toStateId,
            'transition_id' => $transitionId,
            'action_by' => $actionBy,
            'action_reason' => $reason,
            'action_date' => date('Y-m-d H:i:s')
        ];

        return $this->insert($data) !== false;
    }

    /**
     * Get workflow history for a specific record
     */
    public function getRecordHistory(string $recordTable, int $recordId, int $limit = 50): array
    {
        return $this->where('record_table', $recordTable)
                    ->where('record_id', $recordId)
                    ->orderBy('action_date', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get workflow history with state details
     */
    public function getRecordHistoryWithDetails(string $recordTable, int $recordId, int $limit = 50): array
    {
        $history = $this->getRecordHistory($recordTable, $recordId, $limit);
        
        if (empty($history)) {
            return [];
        }
        
        $stateModel = new WorkflowStateModel();
        $userModel = new UserModel();
        
        foreach ($history as &$entry) {
            // Add state details
            if ($entry['from_state_id']) {
                $entry['from_state'] = $stateModel->find($entry['from_state_id']);
            }
            $entry['to_state'] = $stateModel->find($entry['to_state_id']);
            
            // Add user details
            $entry['action_by_user'] = $userModel->find($entry['action_by']);
        }
        
        return $history;
    }

    /**
     * Get all transitions by a user
     */
    public function getUserActivity(int $userId, int $limit = 100): array
    {
        return $this->where('action_by', $userId)
                    ->orderBy('action_date', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get current state of a record
     */
    public function getCurrentState(string $recordTable, int $recordId): ?array
    {
        $latest = $this->where('record_table', $recordTable)
                       ->where('record_id', $recordId)
                       ->orderBy('action_date', 'DESC')
                       ->first();
        
        if ($latest) {
            $stateModel = new WorkflowStateModel();
            return $stateModel->find($latest['to_state_id']);
        }
        
        return null;
    }

    /**
     * Get workflow statistics
     */
    public function getStatistics(int $workflowId, int $days = 30): array
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        
        return [
            'total_transitions' => $this->where('workflow_id', $workflowId)
                                         ->where('action_date >=', $startDate)
                                         ->countAllResults(false),
            'unique_records' => $this->distinct()
                                     ->select('record_id')
                                     ->where('workflow_id', $workflowId)
                                     ->where('action_date >=', $startDate)
                                     ->countAllResults(),
            'active_users' => $this->distinct()
                                   ->select('action_by')
                                   ->where('workflow_id', $workflowId)
                                   ->where('action_date >=', $startDate)
                                   ->countAllResults(),
            'most_common_transitions' => $this->select('from_state_id, to_state_id, COUNT(*) as count')
                                               ->where('workflow_id', $workflowId)
                                               ->where('action_date >=', $startDate)
                                               ->groupBy(['from_state_id', 'to_state_id'])
                                               ->orderBy('count', 'DESC')
                                               ->limit(10)
                                               ->findAll()
        ];
    }

    /**
     * Get records stuck in a state for too long
     */
    public function getStuckRecords(int $workflowId, int $stateId, int $daysStuck = 7): array
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysStuck} days"));
        
        // Get records where the latest transition to this state was before cutoff date
        // and no subsequent transitions exist
        $sql = "
            SELECT wh1.* 
            FROM workflow_history wh1
            WHERE wh1.workflow_id = ? 
                AND wh1.to_state_id = ?
                AND wh1.action_date < ?
                AND NOT EXISTS (
                    SELECT 1 FROM workflow_history wh2
                    WHERE wh2.workflow_id = wh1.workflow_id
                        AND wh2.record_table = wh1.record_table
                        AND wh2.record_id = wh1.record_id
                        AND wh2.action_date > wh1.action_date
                )
            ORDER BY wh1.action_date ASC
        ";
        
        return $this->db->query($sql, [$workflowId, $stateId, $cutoffDate])->getResultArray();
    }
}
