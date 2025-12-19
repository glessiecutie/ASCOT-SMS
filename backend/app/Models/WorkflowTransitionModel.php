<?php

namespace App\Models;

use App\Models\BaseModel;

class WorkflowTransitionModel extends BaseModel
{
    protected $table = 'workflow_transitions';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $enableAuditLog = true;

    protected $allowedFields = [
        'workflow_id',
        'from_state_id',
        'to_state_id',
        'action_name',
        'required_role',
        'requires_reason',
        'is_automatic'
    ];

    protected $validationRules = [
        'workflow_id' => 'required|integer',
        'from_state_id' => 'required|integer',
        'to_state_id' => 'required|integer',
        'action_name' => 'required|max_length[100]'
    ];

    /**
     * Check if transition is valid
     */
    public function isTransitionValid(int $workflowId, int $fromStateId, int $toStateId): bool
    {
        return $this->where('workflow_id', $workflowId)
                    ->where('from_state_id', $fromStateId)
                    ->where('to_state_id', $toStateId)
                    ->countAllResults() > 0;
    }

    /**
     * Get valid transitions from a state
     */
    public function getValidTransitions(int $workflowId, int $fromStateId): array
    {
        return $this->where('workflow_id', $workflowId)
                    ->where('from_state_id', $fromStateId)
                    ->findAll();
    }

    /**
     * Check if user can perform transition
     */
    public function canUserTransition(int $transitionId, string $userRole): bool
    {
        $transition = $this->find($transitionId);
        
        if (!$transition) {
            return false;
        }
        
        // If no role required, anyone can transition
        if (empty($transition['required_role'])) {
            return true;
        }
        
        // Check if user's role matches required role
        return $transition['required_role'] === $userRole;
    }

    /**
     * Get transition details with state information
     */
    public function getTransitionWithStates(int $transitionId): ?array
    {
        $transition = $this->find($transitionId);
        
        if ($transition) {
            $stateModel = new WorkflowStateModel();
            $transition['from_state'] = $stateModel->find($transition['from_state_id']);
            $transition['to_state'] = $stateModel->find($transition['to_state_id']);
        }
        
        return $transition;
    }
}
