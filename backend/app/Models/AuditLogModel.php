<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table = 'audit_logs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'table_name',
        'record_id',
        'action',
        'user_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at'
    ];

    protected $useTimestamps = false;
    protected $createdField = 'created_at';
    protected $updatedField = '';
    protected $deletedField = '';

    protected $validationRules = [
        'table_name' => 'required|max_length[100]',
        'record_id' => 'required|integer',
        'action' => 'required|in_list[CREATE,UPDATE,DELETE,RESTORE]',
        'user_id' => 'required|integer'
    ];

    /**
     * Log a CREATE action
     */
    public function logCreate(string $tableName, int $recordId, array $newValues, int $userId): bool
    {
        return $this->log($tableName, $recordId, 'CREATE', $userId, null, $newValues);
    }

    /**
     * Log an UPDATE action
     */
    public function logUpdate(string $tableName, int $recordId, array $oldValues, array $newValues, int $userId): bool
    {
        return $this->log($tableName, $recordId, 'UPDATE', $userId, $oldValues, $newValues);
    }

    /**
     * Log a DELETE action
     */
    public function logDelete(string $tableName, int $recordId, array $oldValues, int $userId): bool
    {
        return $this->log($tableName, $recordId, 'DELETE', $userId, $oldValues, null);
    }

    /**
     * Log a RESTORE action (soft delete recovery)
     */
    public function logRestore(string $tableName, int $recordId, array $restoredValues, int $userId): bool
    {
        return $this->log($tableName, $recordId, 'RESTORE', $userId, null, $restoredValues);
    }

    /**
     * Generic log method
     */
    protected function log(
        string $tableName, 
        int $recordId, 
        string $action, 
        int $userId, 
        ?array $oldValues, 
        ?array $newValues
    ): bool {
        $request = service('request');
        
        $data = [
            'table_name' => $tableName,
            'record_id' => $recordId,
            'action' => $action,
            'user_id' => $userId,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'ip_address' => $request->getIPAddress(),
            'user_agent' => $request->getUserAgent()->getAgentString(),
            'created_at' => date('Y-m-d H:i:s')
        ];

        return $this->insert($data) !== false;
    }

    /**
     * Get audit trail for a specific record
     */
    public function getRecordHistory(string $tableName, int $recordId, int $limit = 50): array
    {
        return $this->where('table_name', $tableName)
                    ->where('record_id', $recordId)
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get recent changes by a user
     */
    public function getUserActivity(int $userId, int $limit = 100): array
    {
        return $this->where('user_id', $userId)
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get all changes for a table
     */
    public function getTableHistory(string $tableName, int $limit = 100): array
    {
        return $this->where('table_name', $tableName)
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get audit statistics
     */
    public function getStatistics(int $days = 30): array
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        
        return [
            'total_actions' => $this->where('created_at >=', $startDate)->countAllResults(false),
            'creates' => $this->where('action', 'CREATE')->countAllResults(false),
            'updates' => $this->where('action', 'UPDATE')->countAllResults(false),
            'deletes' => $this->where('action', 'DELETE')->countAllResults(false),
            'restores' => $this->where('action', 'RESTORE')->countAllResults(false),
            'active_users' => $this->distinct()
                                  ->select('user_id')
                                  ->where('created_at >=', $startDate)
                                  ->countAllResults(),
            'most_changed_tables' => $this->select('table_name, COUNT(*) as changes')
                                          ->where('created_at >=', $startDate)
                                          ->groupBy('table_name')
                                          ->orderBy('changes', 'DESC')
                                          ->limit(10)
                                          ->findAll()
        ];
    }

    /**
     * Compare old and new values to get only changed fields
     */
    public function getChangedFields(array $oldValues, array $newValues): array
    {
        $changes = [];
        
        foreach ($newValues as $key => $newValue) {
            $oldValue = $oldValues[$key] ?? null;
            
            if ($oldValue != $newValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue
                ];
            }
        }
        
        return $changes;
    }

    /**
     * Purge old audit logs (for maintenance)
     */
    public function purgeOldLogs(int $daysToKeep = 365): int
    {
        $cutoffDate = date('Y-m-d', strtotime("-{$daysToKeep} days"));
        
        return $this->where('created_at <', $cutoffDate)->delete();
    }
}
