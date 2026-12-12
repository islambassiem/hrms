<?php

declare(strict_types=1);

namespace App\Http\Requests\Head;

use App\Concerns\Workflow\WorkflowDecisionValidationRules;
use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class DecideHeadShortLeaveRequest extends FormRequest
{
    use WorkflowDecisionValidationRules;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(PermissionEnum::HEAD_PAGE->value);
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return $this->createRules();
    }
}
