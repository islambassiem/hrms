<?php

declare(strict_types=1);

namespace App\Models\Leave;

use App\Concerns\UserStamp;
use Carbon\CarbonImmutable;
use Database\Factories\Leave\EmployeeLeavePolicyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'leave_policy_id',
    'start_date',
    'end_date',
    'created_by',
    'updated_by',
])]
#[Table('leave_employee_policies')]
/**
 * @property-read CarbonImmutable $start_date
 * @property-read CarbonImmutable|null $end_date
 */
final class EmployeeLeavePolicy extends Model
{
    /** @use HasFactory<EmployeeLeavePolicyFactory> */
    use HasFactory;

    use UserStamp;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<LeavePolicy, $this>
     */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(LeavePolicy::class, 'leave_policy_id');
    }
}
