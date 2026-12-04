<?php

declare(strict_types=1);

namespace App\Models\Lookup;

use App\Concerns\HasLocalizedName;
use App\Concerns\UserStamp;
use Database\Factories\Lookup\OrganizationalUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name_en',
    'name_ar',
    'code',
    'sort_order',
    'type',
    'is_active',
    'parent_id',
    'organization_id',
    'head_id',
    'created_by',
    'updated_by',
])]
#[Table('organizational_units')]
final class OrganizationalUnit extends Model
{
    /** @use HasFactory<OrganizationalUnitFactory> */
    use HasFactory;

    use HasLocalizedName;
    use UserStamp;
}
