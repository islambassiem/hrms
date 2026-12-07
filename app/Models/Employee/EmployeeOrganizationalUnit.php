<?php

declare(strict_types=1);

namespace App\Models\Employee;

use App\Concerns\UserStamp;
use App\Models\Lookup\OrganizationalUnit;
use Carbon\CarbonImmutable;
use Database\Factories\Employee\EmployeeOrganizationalUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'organizational_unit_id',
    'start_date',
    'end_date',
    'created_by',
    'updated_by',
])]
#[Table('employee_organizational_units')]
/**
 * @property-read CarbonImmutable $start_date
 * @property-read CarbonImmutable|null $end_date
 */
final class EmployeeOrganizationalUnit extends Model
{
    /** @use HasFactory<EmployeeOrganizationalUnitFactory> */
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
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }
}
