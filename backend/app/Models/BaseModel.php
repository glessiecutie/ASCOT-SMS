<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * BaseModel with Soft Delete Support
 * All models should extend this for consistent soft delete behavior
 */
class BaseModel extends Model
{
    // Soft delete configuration
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    
    // Audit log configuration
    protected $enableAuditLog = true;
    protected $auditLogModel = null;
    
    // Timestamps
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function __construct()
    {
        parent::__construct();
        
        // Initialize audit log model if enabled
        if ($this->enableAuditLog) {
            $this->auditLogModel = new \App\Models\AuditLogModel();
        }
    }

    /**
     * Override insert to add audit logging
     */
    public function insert($data = null, bool $returnID = true)
    {
        $result = parent::insert($data, $returnID);
        
        if ($result && $this->enableAuditLog) {
            $recordId = $returnID ? $result : $data[$this->primaryKey];
            $userId = $this->getCurrentUserId();
            if ($userId) {
                $this->auditLogModel->logCreate(
                    $this->table,
                    $recordId,
                    is_array($data) ? $data : (array)$data,
                    $userId
                );
            } else {
                log_message('debug', '[AuditLog] Skipped logging CREATE for table ' . $this->table . ' record ' . $recordId . ' due to missing user_id in session.');
            }
        }
        
        return $result;
    }

    /**
     * Override update to add audit logging
     */
    public function update($id = null, $data = null): bool
    {
        // Get old values before update
        if ($this->enableAuditLog && $id) {
            $oldRecord = $this->find($id);
        }
        
        $result = parent::update($id, $data);
        
        if ($result && $this->enableAuditLog && isset($oldRecord)) {
            $userId = $this->getCurrentUserId();
            if ($userId) {
                $this->auditLogModel->logUpdate(
                    $this->table,
                    $id,
                    (array)$oldRecord,
                    is_array($data) ? $data : (array)$data,
                    $userId
                );
            } else {
                log_message('debug', '[AuditLog] Skipped logging UPDATE for table ' . $this->table . ' record ' . $id . ' due to missing user_id in session.');
            }
        }
        
        return $result;
    }

    /**
     * Override delete to implement soft delete
     */
    public function delete($id = null, bool $purge = false)
    {
        if ($purge || !$this->useSoftDeletes) {
            // Hard delete
            if ($this->enableAuditLog) {
                $oldRecord = $this->find($id);
                $userId = $this->getCurrentUserId();
                if ($userId && $oldRecord) {
                    $this->auditLogModel->logDelete(
                        $this->table,
                        $id,
                        (array)$oldRecord,
                        $userId
                    );
                } else if ($oldRecord) {
                    log_message('debug', '[AuditLog] Skipped logging DELETE for table ' . $this->table . ' record ' . $id . ' due to missing user_id in session.');
                }
            }
            
            return parent::delete($id, true);
        }
        
        // Soft delete
        $userId = $this->getCurrentUserId();
        $data = [
            $this->deletedField => date('Y-m-d H:i:s'),
            'deleted_by' => $userId
        ];
        
        return $this->update($id, $data);
    }

    /**
     * Restore a soft-deleted record
     */
    public function restore($id): bool
    {
        if (!$this->useSoftDeletes) {
            return false;
        }
        
        // Temporarily disable soft delete filter
        $this->builder()->where($this->primaryKey, $id);
        
        $data = [
            $this->deletedField => null,
            'deleted_by' => null
        ];
        
        $result = parent::update($id, $data);
        
        if ($result && $this->enableAuditLog) {
            $userId = $this->getCurrentUserId();
            if ($userId) {
                $restoredRecord = $this->withDeleted()->find($id);
                $this->auditLogModel->logRestore(
                    $this->table,
                    $id,
                    (array)$restoredRecord,
                    $userId
                );
            } else {
                log_message('debug', '[AuditLog] Skipped logging RESTORE for table ' . $this->table . ' record ' . $id . ' due to missing user_id in session.');
            }
        }
        
        return $result;
    }

    /**
     * Get only soft-deleted records
     */
    public function onlyDeleted()
    {
        if ($this->useSoftDeletes) {
            $this->builder()->where($this->deletedField . ' IS NOT NULL');
        }
        
        return $this;
    }

    /**
     * Include soft-deleted records in query
     * Compatible with CodeIgniter's withDeleted signature
     */
    public function withDeleted(bool $value = true)
    {
        $this->tempUseSoftDeletes = !$value;
        return $this;
    }

    /**
     * Get current user ID from session
     */
    protected function getCurrentUserId(): ?int
    {
        $session = session();
        return $session->get('user_id') ?? $session->get('userId') ?? null;
    }

    /**
     * Get audit trail for a specific record
     */
    public function getAuditTrail($id, int $limit = 50): array
    {
        if (!$this->enableAuditLog) {
            return [];
        }
        
        return $this->auditLogModel->getRecordHistory($this->table, $id, $limit);
    }

    /**
     * Disable audit logging for this instance
     */
    public function withoutAuditLog()
    {
        $this->enableAuditLog = false;
        return $this;
    }

    /**
     * Enable audit logging for this instance
     */
    public function withAuditLog()
    {
        $this->enableAuditLog = true;
        if (!$this->auditLogModel) {
            $this->auditLogModel = new \App\Models\AuditLogModel();
        }
        return $this;
    }

    /**
     * Get deleted records count
     */
    public function getDeletedCount(): int
    {
        if (!$this->useSoftDeletes) {
            return 0;
        }
        
        return $this->onlyDeleted()->countAllResults();
    }

    /**
     * Permanently delete all soft-deleted records older than X days
     */
    public function purgeDeleted(int $daysOld = 30): int
    {
        if (!$this->useSoftDeletes) {
            return 0;
        }
        
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));
        
        return $this->onlyDeleted()
                    ->where($this->deletedField . ' <', $cutoffDate)
                    ->delete(null, true);
    }

    /**
     * Batch restore multiple records
     */
    public function restoreMultiple(array $ids): int
    {
        if (!$this->useSoftDeletes) {
            return 0;
        }
        
        $restored = 0;
        foreach ($ids as $id) {
            if ($this->restore($id)) {
                $restored++;
            }
        }
        
        return $restored;
    }

    /**
     * Check if a record is soft-deleted
     */
    public function isDeleted($id): bool
    {
        if (!$this->useSoftDeletes) {
            return false;
        }
        
        $record = $this->withDeleted()->find($id);
        
        return $record && $record[$this->deletedField] !== null;
    }
}
