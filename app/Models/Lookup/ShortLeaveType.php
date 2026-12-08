<?php

declare(strict_types=1);

namespace App\Models\Lookup;

use App\Concerns\HasLocalizedName;
use App\Concerns\UserStamp;
use App\Models\Lookup\Workflow;
use Database\Factories\Lookup\ShortLeaveTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name_en',
    'name_ar',
    'workflow_id',
    'code',
    'sort_order',
    'description',
    'created_by',
    'updated_by',
])]
#[Table('lookup_short_leave_types')]
final class ShortLeaveType extends Model
{
    /** @use HasFactory<ShortLeaveTypeFactory> */
    use HasFactory;

    use HasLocalizedName;
    use UserStamp;

    /**
     * @return BelongsTo<Workflow, $this>
     */
    public function workflow(): BelongsTo 
    {
        return $this->belongsTo(Workflow::class);
    }/*  */
}
