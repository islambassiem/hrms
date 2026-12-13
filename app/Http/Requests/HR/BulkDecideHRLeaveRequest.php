<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Concerns\Workflow\WorkflowBulkDecisionValidationRules;
use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class BulkDecideHRLeaveRequest extends FormRequest
{
    use WorkflowBulkDecisionValidationRules;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(PermissionEnum::HR_PAGE->value);
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return [
            ...$this->createRules(),
            ...$this->requestIdsRules('leave_ids', 'leave_requests'),
        ];
    }
}
