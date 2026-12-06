<?php

declare(strict_types=1);

namespace App\Models\Employee;

use App\Concerns\UserStamp;
use App\Enums\EmployeeRankTypeEnum;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use Database\Factories\Employee\EmployeeRankFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'type',
    'academic_rank_id',
    'administrative_rank_id',
    'start_date',
    'end_date',
    'created_by',
    'updated_by',
])]
#[Table('employee_ranks')]
final class EmployeeRank extends Model
{
    /** @use HasFactory<EmployeeRankFactory> */
    use HasFactory;

    use UserStamp;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EmployeeRankTypeEnum::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<AcademicRank, $this>
     */
    public function academicRank(): BelongsTo
    {
        return $this->belongsTo(AcademicRank::class);
    }

    /**
     * @return BelongsTo<AdministrativeRank, $this>
     */
    public function administrativeRank(): BelongsTo
    {
        return $this->belongsTo(AdministrativeRank::class);
    }
}
