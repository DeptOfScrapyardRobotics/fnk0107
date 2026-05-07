<?php

use DeptOfScrapyardRobotics\FNK0107\Services\Daemon\SystemMonitorService;

return [
    'octane' => false,
    'reverb' => false,
    'api_middleware' => [],
    'daemon_hz' => 120,
    'services' => [
        'system_monitor' => [
            'class' => SystemMonitorService::class,
            'settings' => [
                'logs' => [
                    'cpu' => storage_path('cpu_log.csv'),
                    'gpu' => storage_path('gpu_log.csv'),
                    'hdd' => storage_path('hdd_log.csv'),
                    'ram' => storage_path('ram_log.csv'),
                ],
            ],
        ],
    ],

];
