<?php

namespace DeptOfScrapyardRobotics\FNK0107\Actions\Daemon\StartUp;

use DeptOfScrapyardRobotics\FNK0107\Services\Daemon\SystemMonitorService;
use Lorisleiva\Actions\Concerns\AsAction;

class StartSystemMonitorService
{
    use AsAction;

    public function handle(array $settings): SystemMonitorService
    {
        return new SystemMonitorService($settings);
    }
}
