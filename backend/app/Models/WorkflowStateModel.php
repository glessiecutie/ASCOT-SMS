<?php

namespace App\Models;

use App\Models\BaseModel;

class WorkflowStateModel extends BaseModel
{
    protected $table = 'workflow_states';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $enableAuditLog = true;

    protected $allowedFields = [
        'workflow_id',
        'state_code',
        'state_name',
        'description',
        'is_initial',
        'is_final',
        'color',
        'icon',
        'sort_order'
    ];

    protected $validationRules = [
        'workflow_id' => 'required|integer',
        'state_code' => 'required|max_length[50]',
        'state_name' => 'required|max_length[100]'
    ];

    /**
     * Get state by workflow and code
     */
    public function getByWorkflowAndCode(int $workflowId, string $stateCode): ?array
    {
        return $this->where('workflow_id', $workflowId)
                    ->where('state_code', $stateCode)
                    ->first();
    }

    /**
     * Get initial state for a workflow
     */
    public function getInitialState(int $workflowId): ?array
    {
        return $this->where('workflow_id', $workflowId)
                    ->where('is_initial', 1)
                    ->first();
    }

    /**
     * Get final states for a workflow
     */
    public function getFinalStates(int $workflowId): array
    {
        return $this->where('workflow_id', $workflowId)
                    ->where('is_final', 1)
                    ->findAll();
    }

    /**
     * Get all states for a workflow ordered by sort_order
     */
    public function getWorkflowStates(int $workflowId): array
    {
        return $this->where('workflow_id', $workflowId)
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }
}
