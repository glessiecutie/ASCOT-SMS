<?php

namespace App\Models;

use App\Models\BaseModel;

class WorkflowDefinitionModel extends BaseModel
{
    protected $table = 'workflow_definitions';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $enableAuditLog = true;

    protected $allowedFields = [
        'workflow_code',
        'workflow_name',
        'description',
        'is_active'
    ];

    protected $validationRules = [
        'workflow_code' => 'required|max_length[50]|is_unique[workflow_definitions.workflow_code,id,{id}]',
        'workflow_name' => 'required|max_length[100]'
    ];

    /**
     * Get workflow by code
     */
    public function getByCode(string $code): ?array
    {
        return $this->where('workflow_code', $code)->first();
    }

    /**
     * Get all active workflows
     */
    public function getActive(): array
    {
        return $this->where('is_active', 1)->findAll();
    }

    /**
     * Get workflow with its states
     */
    public function getWithStates(int $id): array
    {
        $workflow = $this->find($id);
        
        if ($workflow) {
            $stateModel = new WorkflowStateModel();
            $workflow['states'] = $stateModel->where('workflow_id', $id)
                                              ->orderBy('sort_order', 'ASC')
                                              ->findAll();
        }
        
        return $workflow ?? [];
    }
}
