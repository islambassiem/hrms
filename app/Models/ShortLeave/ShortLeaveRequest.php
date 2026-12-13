<?php

declare(strict_types=1);

namespace App\Models\ShortLeave;

use App\Concerns\UserStamp;
use App\Models\Employee\Employee;
use App\Models\Lookup\ShortLeaveType;
use App\Models\Workflow\WorkflowAction;
use Database\Factories\ShortLeave\ShortLeaveRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable([
    'employee_id',
    'short_leave_type_id',
    'short_leave_date',
    'short_leave_from',
    'short_leave_to',
    'status',
    'created_by',
    'updated_by',
])]
final class ShortLeaveRequest extends Model implements HasMedia
{
    /** @use HasFactory<ShortLeaveRequestFactory> */
    use HasFactory;

    use InteractsWithMedia;
    use UserStamp;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'short_leave_date' => 'immutable_date',
            'short_leave_from' => 'immutable_datetime',
            'short_leave_to' => 'immutable_datetime',
        ];
    }

    /**
     * @return MorphMany<WorkflowAction, $this>
     */
    public function workflowActions(): MorphMany
    {
        return $this->morphMany(WorkflowAction::class, 'actionable');
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<ShortLeaveType, $this>
     */
    public function shortLeaveType(): BelongsTo
    {
        return $this->belongsTo(ShortLeaveType::class);
    }
}
