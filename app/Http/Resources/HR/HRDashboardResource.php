<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Data\HR\HRDashboardData;
use App\Models\Organization\Organization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class HRDashboardResource extends JsonResource
{
    /**
     * @return array{
     *     companyScope: array{
     *         options: list<array{kind: 'group', label: string}|array{kind: 'entity', entityId: int, label: string}>,
     *         selected: array{kind: 'group'}|array{kind: 'entity', entityId: int}
     *     },
     *     metrics: array{
     *         pendingRequests: int,
     *         employeesAwayToday: int,
     *         newRequests: int,
     *         totalActiveEmployees: array{total: int, male: int, female: int}
     *     },
    //  *     actionCenter: array{
    //  *         status: 'available',
    //  *         requests: list<array{
    //  *             id: int,
    //  *             requestType: string,
    //  *             employeeName: string,
    //  *             companyName: string,
    //  *             submittedAt: string,
    //  *             statusLabel: string,
    //  *             isOlderThan48Hours: bool
    //  *         }>
    //  *     },
     *     upcomingLeaves: array{status: 'available', items: list<array{id: int, employeeName: string, companyName: string, leaveType: string, startDate: string, endDate: string}>},
     *     recentQualifications: array{status: 'available', items: list<array{id: int, employeeName: string, companyName: string, qualification: string, updatedAt: string}>},
     *     requestsBreakdown: array{status: 'available', items: list<array{requestType: string, pendingCount: int, completedCount: int}>},
     *     companyComparison: array{status: 'available', presentation: 'comparison'|'summary', items: list<array{companyId: int, companyName: string, activeEmployees: int, pendingRequests: int, employeesAwayToday: int}>}
     * }
     */
    public function toArray(Request $request): array
    {
        $dashboard = $this->dashboard();

        /** @var list<array{kind: 'entity', entityId: int, label: string}> $entityOptions */
        $entityOptions = $dashboard->entities
            ->map(static fn (Organization $entity): array => [
                'kind' => 'entity',
                'entityId' => $entity->id,
                'label' => $entity->name,
            ])
            ->values()
            ->all();

        $insights = HRDashboardInsightsResource::data($dashboard->insights);

        return [
            'companyScope' => [
                'options' => [
                    ['kind' => 'group', 'label' => $this->groupLabel()],
                    ...$entityOptions,
                ],
                'selected' => $dashboard->selectedEntityId === null
                    ? ['kind' => 'group']
                    : ['kind' => 'entity', 'entityId' => $dashboard->selectedEntityId],
            ],
            'metrics' => [
                'pendingRequests' => $dashboard->metrics->pendingRequests,
                'employeesAwayToday' => $dashboard->metrics->employeesAwayToday,
                'newRequests' => $dashboard->metrics->newRequests,
                'totalActiveEmployees' => [
                    'total' => $dashboard->metrics->totalActiveEmployees,
                    'male' => $dashboard->metrics->maleActiveEmployees,
                    'female' => $dashboard->metrics->femaleActiveEmployees,
                ],
            ],
            // 'actionCenter' => HRDashboardActionCenterResource::data($dashboard->actionCenter),
            ...$insights,
        ];
    }

    private function dashboard(): HRDashboardData
    {
        throw_unless(
            $this->resource instanceof HRDashboardData,
            LogicException::class,
            'The HR dashboard resource requires dashboard data.',
        );

        return $this->resource;
    }

    private function groupLabel(): string
    {
        $label = __('All Companies');

        throw_unless(\is_string($label), LogicException::class, 'The All Companies translation must be a string.');

        return $label;
    }
}
