<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\Lookup\Workflow;
use App\Models\Workflow\WorkflowStep;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class WorkflowStepSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /** @var Role $departmentHeadRole */
        $departmentHeadRole = Role::query()
            ->where('name', RoleEnum::DEPARTMENT_HEAD->value)
            ->where('guard_name', 'web')
            ->firstOrFail();

        /** @var Role $hrPersonnelRole */
        $hrPersonnelRole = Role::query()
            ->where('name', RoleEnum::HR_PERSONNEL->value)
            ->where('guard_name', 'web')
            ->firstOrFail();

        foreach ([
            [
                'workflow_code' => WorkflowSeeder::LEAVE_APPROVAL_CODE,
                'name_en' => 'Department Head Approval',
                'name_ar' => 'اعتماد رئيس القسم',
                'code' => 'department_head_approval',
                'description' => 'The requesting employee’s assigned Department Head reviews the Leave request.',
                'step_order' => 1,
                'role_id' => $departmentHeadRole->id,
            ],
            [
                'workflow_code' => WorkflowSeeder::LEAVE_APPROVAL_CODE,
                'name_en' => 'HR Personnel Approval',
                'name_ar' => 'اعتماد شؤون الموظفين',
                'code' => 'hr_personnel_approval',
                'description' => 'HR Personnel completes the Leave request after Department Head approval.',
                'step_order' => 2,
                'role_id' => $hrPersonnelRole->id,
            ],
            [
                'workflow_code' => WorkflowSeeder::SHORT_LEAVE_APPROVAL_CODE,
                'name_en' => 'Department Head Approval',
                'name_ar' => 'اعتماد رئيس القسم',
                'code' => 'department_head_approval',
                'description' => 'The requesting employee’s assigned Department Head reviews the Short Leave request.',
                'step_order' => 1,
                'role_id' => $departmentHeadRole->id,
            ],
            [
                'workflow_code' => WorkflowSeeder::SHORT_LEAVE_APPROVAL_CODE,
                'name_en' => 'HR Personnel Approval',
                'name_ar' => 'اعتماد شؤون الموظفين',
                'code' => 'hr_personnel_approval',
                'description' => 'HR Personnel completes the Short Leave request after Department Head approval.',
                'step_order' => 2,
                'role_id' => $hrPersonnelRole->id,
            ],
        ] as $step) {
            /** @var Workflow $workflow */
            $workflow = Workflow::query()
                ->where('code', $step['workflow_code'])
                ->firstOrFail();

            WorkflowStep::query()->updateOrCreate(
                [
                    'workflow_id' => $workflow->id,
                    'code' => $step['code'],
                ],
                [
                    'name_en' => $step['name_en'],
                    'name_ar' => $step['name_ar'],
                    'description' => $step['description'],
                    'step_order' => $step['step_order'],
                    'role_id' => $step['role_id'],
                ],
            );
        }
    }
}
