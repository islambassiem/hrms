<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Data\HR\HRDashboardActionCenterData;
use App\Data\HR\HRDashboardActionRequestData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class HRDashboardActionCenterResource extends JsonResource
{
    /**
     * @return array{
     *     status: 'available',
     *     requests: list<array{
     *         id: int,
     *         requestType: string,
     *         employeeName: string,
     *         companyName: string,
     *         submittedAt: string,
     *         statusLabel: string,
     *         isOlderThan48Hours: bool
     *     }>
     * }
     */
    public function toArray(Request $request): array
    {
        return self::data($this->actionCenter());
    }

    /**
     * @return array{
     *     status: 'available',
     *     requests: list<array{
     *         id: int,
     *         requestType: string,
     *         employeeName: string,
     *         companyName: string,
     *         submittedAt: string,
     *         statusLabel: string,
     *         isOlderThan48Hours: bool
     *     }>
     * }
     */
    public static function data(HRDashboardActionCenterData $actionCenter): array
    {
        /** @var list<array{
         *     id: int,
         *     requestType: string,
         *     employeeName: string,
         *     companyName: string,
         *     submittedAt: string,
         *     statusLabel: string,
         *     isOlderThan48Hours: bool
         * }> $requests
         */
        $requests = array_map(
            static fn (HRDashboardActionRequestData $request): array => [
                'id' => $request->id,
                'requestType' => $request->requestType,
                'employeeName' => $request->employeeName,
                'companyName' => $request->companyName,
                'submittedAt' => $request->submittedAt->toIso8601String(),
                'statusLabel' => $request->statusLabel,
                'isOlderThan48Hours' => $request->isOlderThan48Hours,
            ],
            $actionCenter->requests,
        );

        return [
            'status' => 'available',
            'requests' => $requests,
        ];
    }

    private function actionCenter(): HRDashboardActionCenterData
    {
        throw_unless(
            $this->resource instanceof HRDashboardActionCenterData,
            LogicException::class,
            'The HR Action Center resource requires Action Center data.',
        );

        return $this->resource;
    }
}
