<?php

declare(strict_types=1);

namespace App\Models\Workflow;

use App\Concerns\UserStamp;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use Database\Factories\Workflow\WorkflowActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Permission\Models\Role;

#[Fillable([
    'workflow_step_id',
    'actionable_type',
    'actionable_id',
    'actor_id',
    'role_id',
    'action',
    'comment',
    'created_by',
    'updated_by',
])]
final class WorkflowAction extends Model
{
    /** @use HasFactory<WorkflowActionFactory> */
    use HasFactory;

    use UserStamp;

    protected function casts()
    {
        return [
            'action' => WorkflowActionEnum::class,
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function workflowActionable(): MorphTo
    {
        return $this->morphTo('actionable');
    }

    /**
     * @return BelongsTo<WorkflowStep, $this>
     */
    public function workflowStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'actor_id');
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}
