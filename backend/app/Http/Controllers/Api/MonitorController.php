<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMonitorRequest;
use App\Http\Requests\UpdateMonitorRequest;
use App\Http\Resources\CheckResultResource;
use App\Http\Resources\MonitorResource;
use App\Models\Monitor;
use App\Services\MonitorChecker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MonitorController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $monitors = Monitor::query()
            ->withStatusSummary()
            ->orderBy('id')
            ->get();

        return MonitorResource::collection($monitors);
    }

    public function store(StoreMonitorRequest $request): JsonResponse
    {
        $monitor = Monitor::query()->create($request->validated());

        return MonitorResource::make($this->monitorWithSummary($monitor))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Monitor $monitor): MonitorResource
    {
        return MonitorResource::make($this->monitorWithSummary($monitor));
    }

    public function update(UpdateMonitorRequest $request, Monitor $monitor): MonitorResource
    {
        $monitor->update($request->validated());

        return MonitorResource::make($this->monitorWithSummary($monitor));
    }

    public function destroy(Monitor $monitor): Response
    {
        $monitor->delete();

        return response()->noContent();
    }

    public function checks(Monitor $monitor): AnonymousResourceCollection
    {
        $results = $monitor->checkResults()
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->paginate();

        return CheckResultResource::collection($results);
    }

    public function check(Monitor $monitor, MonitorChecker $checker): CheckResultResource
    {
        return CheckResultResource::make($checker->check($monitor));
    }

    private function monitorWithSummary(Monitor $monitor): Monitor
    {
        return Monitor::query()
            ->withStatusSummary()
            ->whereKey($monitor->getKey())
            ->firstOrFail();
    }
}
