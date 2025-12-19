<?php

namespace App\Libraries;

use App\Models\RisHistoryModel;

/**
 * RIS History Tracker Library
 * 
 * Provides convenient methods to track RIS movements throughout the workflow
 * Automatically logs all status changes with proper action types and remarks
 */
class RisHistoryTracker
{
    protected $requestId;
    protected $currentStatus;
    protected $actionBy;

    /**
     * Initialize tracker for a specific RIS request
     * 
     * @param int $requestId RIS request ID
     * @param int $actionBy User ID performing actions
     */
    public function __construct(int $requestId, int $actionBy)
    {
        $this->requestId = $requestId;
        $this->actionBy = $actionBy;
        
        // Get current status
        $historyModel = new RisHistoryModel();
        $latest = $historyModel->getCurrentStatus($requestId);
        $this->currentStatus = $latest ? $latest['to_status'] : null;
    }

    /**
     * Log a status change
     * 
     * @param string $toStatus New status
     * @param string|null $remarks Optional remarks
     * @param array|null $metadata Optional metadata
     * @return bool Success
     */
    public function logStatusChange(string $toStatus, ?string $remarks = null, ?array $metadata = null): bool
    {
        $result = RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            $toStatus,
            $this->actionBy,
            'STATUS_CHANGE',
            $remarks,
            $metadata
        );

        if ($result) {
            $this->currentStatus = $toStatus;
        }

        return $result !== false;
    }

    /**
     * Log validation action
     * 
     * @param bool $approved Whether validated or rejected
     * @param string|null $remarks Validation remarks
     * @return bool Success
     */
    public function logValidation(bool $approved, ?string $remarks = null): bool
    {
        $toStatus = $approved ? 'Validated' : 'Declined';
        
        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            $toStatus,
            $this->actionBy,
            'VALIDATION',
            $remarks,
            ['validated' => $approved]
        );
    }

    /**
     * Log approval action (e.g., VPAA approval)
     * 
     * @param bool $approved Whether approved or rejected
     * @param string|null $remarks Approval remarks
     * @param string $approvedStatus Status when approved
     * @return bool Success
     */
    public function logApproval(bool $approved, ?string $remarks = null, string $approvedStatus = 'VPAA_Signed'): bool
    {
        $toStatus = $approved ? $approvedStatus : 'Declined';
        
        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            $toStatus,
            $this->actionBy,
            'APPROVAL',
            $remarks,
            ['approved' => $approved]
        );
    }

    /**
     * Log decline/rejection action
     * 
     * @param string $reason REQUIRED reason for decline
     * @param array|null $metadata Optional metadata
     * @return bool Success
     */
    public function logDecline(string $reason, ?array $metadata = null): bool
    {
        if (empty($reason)) {
            log_message('error', 'Decline reason is required for request ' . $this->requestId);
            return false;
        }

        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            'Declined',
            $this->actionBy,
            'DECLINE',
            $reason,
            $metadata
        ) !== false;
    }

    /**
     * Log item issuance
     * 
     * @param string|null $remarks Issuance notes
     * @param array|null $issuedItems Items issued details
     * @return bool Success
     */
    public function logIssuance(?string $remarks = null, ?array $issuedItems = null): bool
    {
        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            'Items_Issued',
            $this->actionBy,
            'ISSUANCE',
            $remarks,
            ['issued_items' => $issuedItems]
        ) !== false;
    }

    /**
     * Log transfer to another office/user
     * 
     * @param string $toStatus New status after transfer
     * @param string|null $remarks Transfer remarks
     * @param array|null $transferDetails Transfer details (to_user_id, to_office_id, etc)
     * @return bool Success
     */
    public function logTransfer(string $toStatus, ?string $remarks = null, ?array $transferDetails = null): bool
    {
        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            $toStatus,
            $this->actionBy,
            'TRANSFER',
            $remarks,
            $transferDetails
        ) !== false;
    }

    /**
     * Log completion of RIS
     * 
     * @param string|null $remarks Completion remarks
     * @return bool Success
     */
    public function logCompletion(?string $remarks = null): bool
    {
        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            'Completed',
            $this->actionBy,
            'COMPLETION',
            $remarks
        ) !== false;
    }

    /**
     * Log archival by Budget office
     * 
     * @param string|null $remarks Archive remarks
     * @return bool Success
     */
    public function logArchive(?string $remarks = null): bool
    {
        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            'Archived',
            $this->actionBy,
            'ARCHIVE',
            $remarks
        ) !== false;
    }

    /**
     * Log restoration of declined/deleted request
     * 
     * @param string $toStatus Status to restore to
     * @param string|null $remarks Restore reason
     * @return bool Success
     */
    public function logRestore(string $toStatus, ?string $remarks = null): bool
    {
        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            $toStatus,
            $this->actionBy,
            'RESTORE',
            $remarks
        ) !== false;
    }

    /**
     * Log edit/update action (when significant fields changed)
     * 
     * @param array $changedFields Array of changed field names
     * @param string|null $remarks Edit remarks
     * @return bool Success
     */
    public function logEdit(array $changedFields, ?string $remarks = null): bool
    {
        return RisHistoryModel::logAction(
            $this->requestId,
            $this->currentStatus,
            $this->currentStatus, // Status unchanged
            $this->actionBy,
            'EDIT',
            $remarks,
            ['changed_fields' => $changedFields]
        ) !== false;
    }

    /**
     * Get complete history for this RIS
     * 
     * @return array History records
     */
    public function getHistory(): array
    {
        $historyModel = new RisHistoryModel();
        return $historyModel->getRequestHistory($this->requestId);
    }

    /**
     * Get formatted timeline for UI display
     * 
     * @return array Timeline entries
     */
    public function getTimeline(): array
    {
        $historyModel = new RisHistoryModel();
        return $historyModel->getRequestTimeline($this->requestId);
    }

    /**
     * Static helper to quickly log an action without instantiating tracker
     * 
     * @param int $requestId RIS request ID
     * @param string $fromStatus Previous status
     * @param string $toStatus New status
     * @param int $actionBy User ID
     * @param string $actionType Action type
     * @param string|null $remarks Remarks
     * @param array|null $metadata Metadata
     * @return bool Success
     */
    public static function quickLog(
        int $requestId,
        ?string $fromStatus,
        string $toStatus,
        int $actionBy,
        string $actionType = 'STATUS_CHANGE',
        ?string $remarks = null,
        ?array $metadata = null
    ): bool {
        return RisHistoryModel::logAction(
            $requestId,
            $fromStatus,
            $toStatus,
            $actionBy,
            $actionType,
            $remarks,
            $metadata
        ) !== false;
    }
}
