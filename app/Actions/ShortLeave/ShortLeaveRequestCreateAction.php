<?php

declare(strict_types=1);

namespace App\Actions\ShortLeave;

use App\Actions\AttachMediaAction;
use App\Actions\Workflow\WorkflowActionPopulationAction;
use App\Concerns\ShortLeave\ShortLeaveRequestValidationRules;
use App\Data\ShortLeave\ShortLeaveRequestData;
use App\Models\Employee\Employee;
use App\Models\Lookup\ShortLeaveType;
use App\Models\ShortLeave\ShortLeaveRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Creates short leave requests. */
final class ShortLeaveRequestCreateAction
{
    use ShortLeaveRequestValidationRules;

    /**
     * @param  UploadedFile|array<UploadedFile>|null  $attachments
     *
     * @throws ValidationException
     */
    public function handle(
        ShortLeaveRequestData $data,
        UploadedFile|array|null $attachments = null,
    ): ShortLeaveRequest {
        Validator::make($data->toArray(), $this->createRules())->validate();
        /** @var int|null $currentUserId */
        $currentUserId = Auth::id();

        $created = DB::transaction(function () use ($data, $currentUserId): ShortLeaveRequest {
            /** @var Employee $requester */
            $requester = Employee::query()
                ->lockForUpdate()
                ->findOrFail($data->employee_id);

            /** @var ShortLeaveType $shortLeaveType */
            $shortLeaveType = ShortLeaveType::query()
                ->with('workflow')
                ->findOrFail($data->short_leave_type_id);

            /** @var array<string, mixed> $payload */
            $payload = [
                ...$data->toArray(),
                'created_by' => $currentUserId,
                'updated_by' => $currentUserId,
            ];

            /** @var ShortLeaveRequest $shortLeaveRequest */
            $shortLeaveRequest = ShortLeaveRequest::query()->create($payload);

            $workflow = $shortLeaveType->workflow;

            if ($workflow === null) {
                throw ValidationException::withMessages([
                    'short_leave_type_id' => __('The selected Short Leave Type has no configured workflow.'),
                ]);
            }

            resolve(WorkflowActionPopulationAction::class)->handle(
                $shortLeaveRequest,
                $requester,
                $workflow,
                $currentUserId,
            );

            return $shortLeaveRequest;
        });

        if ($attachments !== null) {
            resolve(AttachMediaAction::class)->handle($created, $attachments);
        }

        return $created;
    }
}
