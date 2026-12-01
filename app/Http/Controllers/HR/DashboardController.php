<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Data\HR\HRDashboardFiltersData;
use App\Http\Requests\HR\IndexHRDashboardRequest;
use App\Http\Resources\HR\HRDashboardResource;
use App\Queries\HR\HRDashboardQuery;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController
{
    public function index(
        IndexHRDashboardRequest $request,
        HRDashboardQuery $query,
    ): Response {
        $validated = $request->validated();
        $filters = HRDashboardFiltersData::from([
            'entityId' => $validated['entity_id'] ?? null,
        ]);

        return Inertia::render('hr/dashboard', [
            'hrDashboard' => HRDashboardResource::make($query->run(
                $filters,
                CarbonImmutable::now(),
            ))
                ->resolve($request),
        ]);
    }
}
