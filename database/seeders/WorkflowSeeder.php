<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Lookup\Workflow;
use Illuminate\Database\Seeder;

class WorkflowSeeder extends Seeder
{
    public const LEAVE_APPROVAL_CODE = 'leave_approval';

    public const SHORT_LEAVE_APPROVAL_CODE = 'short_leave_approval';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            [
                'name_en' => 'Leave Approval',
                'name_ar' => 'اعتماد الإجازة',
                'code' => self::LEAVE_APPROVAL_CODE,
                'sort_order' => 1,
            ],
            [
                'name_en' => 'Short Leave Approval',
                'name_ar' => 'اعتماد الاستئذان',
                'code' => self::SHORT_LEAVE_APPROVAL_CODE,
                'sort_order' => 2,
            ],
        ] as $workflow) {
            Workflow::query()->updateOrCreate(
                ['code' => $workflow['code']],
                $workflow,
            );
        }
    }
}
