<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\Gender;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Lookup\ShortLeaveType;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @mixin ShortLeaveRequest
 */
final class HRShortLeaveRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var CarbonImmutable $shortLeaveDate */
        $shortLeaveDate = $this->short_leave_date;

        /** @var CarbonImmutable $shortLeaveFrom */
        $shortLeaveFrom = $this->short_leave_from;

        /** @var CarbonImmutable $shortLeaveTo */
        $shortLeaveTo = $this->short_leave_to;

        /** @var CarbonInterface $submittedAt */
        $submittedAt = $this->created_at;

        $employee = $this->relationLoaded('employee')
            ? $this->getRelation('employee')
            : null;
        $shortLeaveType = $this->relationLoaded('shortLeaveType')
            ? $this->getRelation('shortLeaveType')
            : null;

        return [
            'id' => $this->id,
            'employee' => $employee instanceof Employee ? $this->employeeData($employee) : null,
            'shortLeaveType' => $shortLeaveType instanceof ShortLeaveType ? [
                'id' => $shortLeaveType->id,
                'name' => $shortLeaveType->name,
                'description' => $shortLeaveType->description,
            ] : null,
            'shortLeaveDate' => $shortLeaveDate->toDateString(),
            'shortLeaveFrom' => $shortLeaveFrom->format('H:i'),
            'shortLeaveTo' => $shortLeaveTo->format('H:i'),
            'status' => $this->status,
            'submittedDate' => $submittedAt->toDateString(),
            'attachments' => $this->attachments(),
            'workflowActions' => $this->workflowActions(),
            'canDecide' => $this->canDecide($request),
        ];
    }

    /** @return array<string, int|string|null> */
    private function employeeData(Employee $employee): array
    {
        $department = $employee->relationLoaded('department')
            ? $employee->getRelation('department')
            : null;
        $gender = $employee->relationLoaded('gender')
            ? $employee->getRelation('gender')
            : null;

        return [
            'id' => $employee->id,
            'name' => Str::squish($employee->name),
            'employeeCode' => $employee->employee_code,
            'department' => $department instanceof OrganizationalUnit ? $department->name : null,
            'gender' => $gender instanceof Gender ? $gender->name : null,
        ];
    }

    /** @return array<int, array{id: int, name: string, sizeBytes: int, mimeType: string|null, downloadUrl: string}> */
    private function attachments(): array
    {
        if (! $this->relationLoaded('media')) {
            return [];
        }

        return $this->getMedia()->map(
            fn (Media $media): array => [
                'id' => $media->id,
                'name' => $media->file_name,
                'sizeBytes' => (int) $media->size,
                'mimeType' => $media->mime_type,
                'downloadUrl' => route('hr.short-leaves.attachments.download', [
                    'shortLeave' => $this->id,
                    'media' => $media->id,
                ]),
            ],
        )->values()->all();
    }

    /** @return list<array{id: int, stepName: string, stepOrder: int, action: string, comment: string|null, actorName: string|null}> */
    private function workflowActions(): array
    {
        if (! $this->relationLoaded('workflowActions')) {
            return [];
        }

        return array_values(collect($this->loadedWorkflowActions())
            ->map(function (WorkflowAction $workflowAction): array {
                $step = $workflowAction->relationLoaded('workflowStep')
                    ? $workflowAction->getRelation('workflowStep')
                    : null;
                $actor = $workflowAction->relationLoaded('actor')
                    ? $workflowAction->getRelation('actor')
                    : null;

                return [
                    'id' => $workflowAction->id,
                    'stepName' => $step instanceof WorkflowStep
                        ? (app()->getLocale() === 'ar' ? $step->name_ar : $step->name_en)
                        : $this->translatedString('Not available'),
                    'stepOrder' => $step instanceof WorkflowStep ? $step->step_order : 0,
                    'action' => $this->workflowActionValue($workflowAction),
                    'comment' => $workflowAction->comment,
                    'actorName' => $actor instanceof Employee ? Str::squish($actor->name) : null,
                ];
            })
            ->sortBy([
                ['stepOrder', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->all());
    }

    private function canDecide(Request $request): bool
    {
        $user = $request->user();

        if (! $user instanceof User
            || ! $this->relationLoaded('workflowActions')
            || $this->status !== WorkflowActionEnum::PENDING->value) {
            return false;
        }

        $actorId = $this->integerOrNull($user->employee()->value('id'));
        $roleIds = [];

        foreach ($user->roles()->pluck('id') as $roleId) {
            $integerRoleId = $this->integerOrNull($roleId);

            if ($integerRoleId !== null) {
                $roleIds[] = $integerRoleId;
            }
        }

        $nextAction = collect($this->loadedWorkflowActions())
            ->filter(
                fn (WorkflowAction $action): bool => $this->workflowActionValue($action) === WorkflowActionEnum::PENDING->value,
            )
            ->sortBy(function (WorkflowAction $action): array {
                $step = $action->relationLoaded('workflowStep')
                    ? $action->getRelation('workflowStep')
                    : null;

                return [
                    $step instanceof WorkflowStep ? $step->step_order : PHP_INT_MAX,
                    $action->id,
                ];
            })
            ->first();

        if (! $nextAction instanceof WorkflowAction || $nextAction->role_id === null) {
            return false;
        }

        $nextActorId = $this->integerOrNull($nextAction->actor_id);
        $nextRoleId = $this->integerOrNull($nextAction->role_id);

        if ($nextRoleId === null) {
            return false;
        }

        return ($nextActorId === null || $nextActorId === $actorId)
            && in_array($nextRoleId, $roleIds, true);
    }

    /** @return list<WorkflowAction> */
    private function loadedWorkflowActions(): array
    {
        if (! $this->relationLoaded('workflowActions')) {
            return [];
        }

        $actions = $this->getRelation('workflowActions');

        if (! is_iterable($actions)) {
            return [];
        }

        $workflowActions = [];

        foreach ($actions as $action) {
            if ($action instanceof WorkflowAction) {
                $workflowActions[] = $action;
            }
        }

        return $workflowActions;
    }

    private function workflowActionValue(WorkflowAction $workflowAction): string
    {
        $action = $workflowAction->getRawOriginal('action');

        return is_string($action) ? $action : '';
    }

    private function translatedString(string $key): string
    {
        $translation = __($key);

        return is_string($translation) ? $translation : $key;
    }

    private function integerOrNull(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }
}
