<?php

namespace DeptOfScrapyardRobotics\FNK0107\Http\Controllers\API;

use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\Log\ReadStatLog;
use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\RAM\GetMemoryInfo;
use DeptOfScrapyardRobotics\FNK0107\Http\Requests\API\GetStatLogRequest;
use Illuminate\Http\JsonResponse;

class RAMStatsAPIController
{
    public function memoryInfo(): JsonResponse
    {
        return response()->json(GetMemoryInfo::run());
    }

    public function log(GetStatLogRequest $request): JsonResponse
    {
        return response()->json([
            'log' => ReadStatLog::run(
                config('pironman5.services.system_monitor.settings.logs.ram'),
                $request->numLines(),
            ),
        ]);
    }
}
