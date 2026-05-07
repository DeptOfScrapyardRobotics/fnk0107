<?php

namespace DeptOfScrapyardRobotics\FNK0107\Http\Controllers\API;

use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\HDD\GetMountedDiskInfo;
use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\Log\ReadStatLog;
use DeptOfScrapyardRobotics\FNK0107\Http\Requests\API\GetStatLogRequest;
use Illuminate\Http\JsonResponse;

class HDDStatsAPIController
{
    public function diskInfo(): JsonResponse
    {
        return response()->json(['disks' => GetMountedDiskInfo::run()]);
    }

    public function log(GetStatLogRequest $request): JsonResponse
    {
        return response()->json([
            'log' => ReadStatLog::run(
                config('pironman5.services.system_monitor.settings.logs.hdd'),
                $request->numLines(),
            ),
        ]);
    }
}
