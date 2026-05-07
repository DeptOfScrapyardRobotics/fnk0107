<?php

namespace DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\CPU;

use Lorisleiva\Actions\Concerns\AsAction;

class GetCPUTemp
{
    use AsAction;

    public function handle(): float
    {
        $cpu_temp = 0.0;
        $cpu_temp_raw = @file_get_contents('/sys/class/thermal/thermal_zone0/temp');
        if($cpu_temp_raw !== false) {
            $cpu_temp = (int) trim($cpu_temp_raw) / 1000;
        }

        return $cpu_temp;
    }
}
