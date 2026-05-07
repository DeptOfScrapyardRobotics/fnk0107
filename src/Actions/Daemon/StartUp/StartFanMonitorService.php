<?php

namespace DeptOfScrapyardRobotics\FNK0107\Actions\Daemon\StartUp;

use Lorisleiva\Actions\Concerns\AsAction;
use DeptOfScrapyardRobotics\FNK0107\Services\Daemon\FanMonitorService;

class StartFanMonitorService
{
    use AsAction;

    public function handle(array $settings): FanMonitorService
    {
        return new FanMonitorService($settings);
    }
}
