<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Lookup\ShortLeaveType;
use App\Models\Lookup\Workflow;
use Illuminate\Database\Seeder;

class ShortLeaveTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /** @var Workflow $workflow */
        $workflow = Workflow::query()
            ->where('code', WorkflowSeeder::SHORT_LEAVE_APPROVAL_CODE)
            ->firstOrFail();

        foreach ([
            [
                'name_en' => 'Personal / Urgent Errand',
                'name_ar' => 'استئذان شخصي / ظرف طارئ',
                'code' => 'personal_urgent_errand',
                'sort_order' => 1,
            ],
            [
                'name_en' => 'Medical Appointment',
                'name_ar' => 'موعد طبي',
                'code' => 'medical_appointment',
                'sort_order' => 2,
            ],
            [
                'name_en' => 'Official Appointment',
                'name_ar' => 'موعد رسمي / حكومي',
                'code' => 'official_appointment',
                'sort_order' => 3,
            ],
        ] as $shortLeaveType) {
            ShortLeaveType::query()->updateOrCreate(
                ['code' => $shortLeaveType['code']],
                [
                    ...$shortLeaveType,
                    'workflow_id' => $workflow->id,
                ],
            );
        }
    }
}
