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

        ShortLeaveType::factory(3)->create([
            'workflow_id' => $workflow->id,
        ]);
    }
}
