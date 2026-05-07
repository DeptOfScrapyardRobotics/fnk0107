<?php

namespace DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\GPU;

use Lorisleiva\Actions\Concerns\AsAction;

class GetGPULoad
{
    use AsAction;

    public function handle(): float
    {
        $gpu_load = 0.0;
        $gpu_load_raw = shell_exec('cat /sys/class/devfreq/devfreq0/load 2>/dev/null');
        if(is_string($gpu_load_raw) && trim($gpu_load_raw) !== '') {
            $gpu_load = (float) trim($gpu_load_raw);
        }

        return $gpu_load;
    }
}
