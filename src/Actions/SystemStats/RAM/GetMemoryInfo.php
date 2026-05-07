<?php

namespace DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\RAM;

use DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats\MemoryInfo;
use Lorisleiva\Actions\Concerns\AsAction;

class GetMemoryInfo
{
    use AsAction;

    public function handle(): MemoryInfo
    {
        $mem_total = 0.0;
        $mem_available = 0.0;
        $meminfo = @file('/proc/meminfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if(is_array($meminfo)) {
            foreach($meminfo as $line) {
                if(preg_match('/^MemTotal:\s+(\d+)/', $line, $matches)) {
                    $mem_total = (float) $matches[1];
                    continue;
                }

                if(preg_match('/^MemAvailable:\s+(\d+)/', $line, $matches)) {
                    $mem_available = (float) $matches[1];
                }
            }
        }

        $memory_pct = 0.0;
        $memory_total_bytes = $mem_total * 1024;
        $memory_available_bytes = $mem_available * 1024;
        $memory_used_bytes = max(0, $memory_total_bytes - $memory_available_bytes);
        $memory_total_gb = 0.0;
        $memory_used_gb = 0.0;
        if($mem_total > 0) {
            $memory_pct = (($mem_total - $mem_available) / $mem_total) * 100;
            $memory_total_gb = $memory_total_bytes / (1024 ** 3);
            $memory_used_gb = $memory_used_bytes / (1024 ** 3);
        }

        return new MemoryInfo(
            total_bytes:     $memory_total_bytes,
            available_bytes: $memory_available_bytes,
            used_bytes:      $memory_used_bytes,
            total_gb:        round($memory_total_gb, 2),
            used_gb:         round($memory_used_gb, 2),
            percent_used:    round($memory_pct, 2),
        );
    }
}
