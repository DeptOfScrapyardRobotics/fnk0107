<?php

namespace DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\CPU;

use DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats\CPUCoreLoads;
use Lorisleiva\Actions\Concerns\AsAction;

class GetCPUCoreLoads
{
    use AsAction;

    public function handle(array $prev_cpu_stats = []): CPUCoreLoads
    {
        $stat_lines = @file('/proc/stat', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if (!is_array($stat_lines)) {
            return new CPUCoreLoads(cpu_load: 0.0, cpu_cores: [], prev: []);
        }

        $current = [];
        foreach ($stat_lines as $line) {
            if (!preg_match('/^(cpu\d+)\s+(.+)$/', $line, $matches)) {
                continue;
            }
            $fields = array_map('intval', preg_split('/\s+/', trim($matches[2])));
            // Fields: user, nice, system, idle, iowait, irq, softirq, steal, ...
            $idle  = ($fields[3] ?? 0) + ($fields[4] ?? 0); // idle + iowait
            $total = array_sum($fields);
            $current[$matches[1]] = ['idle' => $idle, 'total' => $total];
        }

        if (empty($prev_cpu_stats)) {
            return new CPUCoreLoads(cpu_load: 0.0, cpu_cores: [], prev: $current);
        }

        $core_loads = [];
        foreach ($current as $core => $now) {
            $prev        = $prev_cpu_stats[$core] ?? $now;
            $idle_delta  = $now['idle']  - $prev['idle'];
            $total_delta = $now['total'] - $prev['total'];
            $pct = $total_delta > 0
                ? (($total_delta - $idle_delta) / $total_delta) * 100
                : 0.0;
            $core_loads[$core] = round($pct, 2);
        }

        $avg = count($core_loads) > 0
            ? array_sum($core_loads) / count($core_loads)
            : 0.0;

        return new CPUCoreLoads(
            cpu_load:  round($avg, 2),
            cpu_cores: array_values($core_loads),
            prev:      $current,
        );
    }
}
