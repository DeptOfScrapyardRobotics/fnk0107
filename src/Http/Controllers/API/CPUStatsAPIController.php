<?php

namespace DeptOfScrapyardRobotics\FNK0107\Http\Controllers\API;

use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\CPU\GetCPUCoreLoads;
use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\CPU\GetCPUTemp;
use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\Log\ReadStatLog;
use DeptOfScrapyardRobotics\FNK0107\Http\Requests\API\GetCPUCoreLoadsRequest;
use DeptOfScrapyardRobotics\FNK0107\Http\Requests\API\GetStatLogRequest;
use Illuminate\Http\JsonResponse;

class CPUStatsAPIController
{
    public function coreLoads(GetCPUCoreLoadsRequest $request): JsonResponse
    {
        return response()->json(
            GetCPUCoreLoads::run($request->prevCpuStats())
        );
    }

    public function temp(): JsonResponse
    {
        return response()->json([
            'temp' => GetCPUTemp::run(),
        ]);
    }

    public function log(GetStatLogRequest $request): JsonResponse
    {
        return response()->json([
            'log' => ReadStatLog::run(
                config('pironman5.services.system_monitor.settings.logs.cpu'),
                $request->numLines(),
            ),
        ]);
    }
}
