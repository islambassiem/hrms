<?php

declare(strict_types=1);

namespace App\Models\Employee;

use App\Concerns\UserStamp;
use App\Models\Lookup\JobTitle;
use Carbon\CarbonImmutable;
use Database\Factories\Employee\EmployeeJobTitleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'job_title_id',
    'start_date',
    'end_date',
    'created_by',
    'updated_by',
])]
/**
 * @property-read CarbonImmutable $start_date
 * @property-read CarbonImmutable|null $end_date
 */
final class EmployeeJobTitle extends Model
{
    /** @use HasFactory<EmployeeJobTitleFactory> */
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
     * @return BelongsTo<JobTitle, $this>
     */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }
}
