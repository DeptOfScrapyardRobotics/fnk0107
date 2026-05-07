<?php

namespace DeptOfScrapyardRobotics\FNK0107\Services\Daemon;

use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\CPU\GetCPUCoreLoads;
use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\CPU\GetCPUTemp;
use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\GPU\GetGPULoad;
use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\HDD\GetMountedDiskInfo;
use DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\RAM\GetMemoryInfo;
use DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats\CPUCoreLoads;
use DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats\MemoryInfo;
use DeptOfScrapyardRobotics\FNK0107\Events\CPUStatsChanged;
use DeptOfScrapyardRobotics\FNK0107\Events\HDDStatsChanged;
use DeptOfScrapyardRobotics\FNK0107\Events\RAMStatsChanged;
use parallel\Runtime;

class ParallelSystemMonitorService extends DaemonService
{
    protected const float BROADCAST_COOLDOWN = 0.5;

    protected array $disks = [];

    protected float $cpu_temp = 0;

    protected float $gpu_load = 0;

    protected ?MemoryInfo $memory_info = null;

    protected ?CPUCoreLoads $core_loads = null;

    protected float $broadcastAccumulator = self::BROADCAST_COOLDOWN;

    protected float $ramBroadcastAccumulator = self::BROADCAST_COOLDOWN;

    protected float $hddBroadcastAccumulator = self::BROADCAST_COOLDOWN;

    /** @var Runtime[] */
    protected array $runtimes = [
        'gpu_load' => null,
        'cpu_temp' => null,
        'disks' => null,
        'memory_info' => null,
        'core_loads' => null,
    ];

    public function __construct(array $settings)
    {
        parent::__construct($settings);
        $this->init();
    }

    protected function init(): void
    {
        $this->runtimes = array_map(fn () => new Runtime(base_path('vendor/autoload.php')), $this->runtimes);
        $gpu_load = $this->runtimes['gpu_load']->run(fn () => GetGPULoad::run());
        $cpu_temp = $this->runtimes['cpu_temp']->run(fn () => GetCPUTemp::run());
        $disks = $this->runtimes['disks']->run(fn () => GetMountedDiskInfo::run());
        $memory_info = $this->runtimes['memory_info']->run(fn () => GetMemoryInfo::run());
        $core_loads = $this->runtimes['core_loads']->run(fn () => GetCPUCoreLoads::run());

        $this->gpu_load = $gpu_load->value();
        $this->cpu_temp = $cpu_temp->value();
        $this->disks = $disks->value();
        $this->memory_info = $memory_info->value();
        $this->core_loads = $core_loads->value();
    }

    public function getDisks(): array
    {
        return $this->disks;
    }

    public function getCpuTemp(): float
    {
        return $this->cpu_temp;
    }

    public function getGpuLoad(): float
    {
        return $this->gpu_load;
    }

    public function getMemoryInfo(): ?MemoryInfo
    {
        return $this->memory_info;
    }

    public function getCoreLoads(): ?CPUCoreLoads
    {
        return $this->core_loads;
    }

    private function logCpu(): void
    {
        $path = $this->settings['logs']['cpu'] ?? null;
        $cores = $this->core_loads?->cpu_cores ?? [];

        if (! $path || empty($cores)) {
            return;
        }

        $file_exists = file_exists($path);
        $handle = fopen($path, 'a');

        if (! $handle) {
            return;
        }

        if (! $file_exists) {
            $headers = ['timestamp', 'cpu_temp', 'cpu_load'];
            for ($i = 0; $i < count($cores); $i++) {
                $headers[] = "core_{$i}";
            }
            fputcsv($handle, $headers);
        }

        $row = [date('Y-m-d H:i:s.').substr((string) microtime(), 2, 6), $this->cpu_temp, $this->core_loads->cpu_load];
        foreach ($cores as $load) {
            $row[] = $load;
        }

        fputcsv($handle, $row);
        fclose($handle);
    }

    private function logGpu(): void
    {
        $path = $this->settings['logs']['gpu'] ?? null;

        if (! $path) {
            return;
        }

        $file_exists = file_exists($path);
        $handle = fopen($path, 'a');

        if (! $handle) {
            return;
        }

        if (! $file_exists) {
            fputcsv($handle, ['timestamp', 'gpu_load']);
        }

        fputcsv($handle, [date('Y-m-d H:i:s.').substr((string) microtime(), 2, 6), $this->gpu_load]);
        fclose($handle);
    }

    private function logRam(): void
    {
        $path = $this->settings['logs']['ram'] ?? null;

        if (! $path || ! $this->memory_info) {
            return;
        }

        $file_exists = file_exists($path);
        $handle = fopen($path, 'a');

        if (! $handle) {
            return;
        }

        if (! $file_exists) {
            fputcsv($handle, ['timestamp', 'used_bytes', 'total_bytes', 'used_gb', 'total_gb', 'percent_used']);
        }

        fputcsv($handle, [
            date('Y-m-d H:i:s.').substr((string) microtime(), 2, 6),
            $this->memory_info->used_bytes,
            $this->memory_info->total_bytes,
            $this->memory_info->used_gb,
            $this->memory_info->total_gb,
            $this->memory_info->percent_used,
        ]);

        fclose($handle);
    }

    private function logHdd(): void
    {
        $path = $this->settings['logs']['hdd'] ?? null;

        if (! $path || empty($this->disks)) {
            return;
        }

        $file_exists = file_exists($path);
        $handle = fopen($path, 'a');

        if (! $handle) {
            return;
        }

        if (! $file_exists) {
            fputcsv($handle, ['timestamp', 'device', 'type', 'mounted', 'total_gb', 'used_gb', 'free_gb', 'percent_used']);
        }

        $timestamp = date('Y-m-d H:i:s.').substr((string) microtime(), 2, 6);

        foreach ($this->disks as $disk) {
            fputcsv($handle, [
                $timestamp,
                $disk->device,
                $disk->type,
                $disk->mounted ? '1' : '0',
                $disk->total_gb,
                $disk->used_gb,
                $disk->free_gb,
                $disk->percent_used,
            ]);
        }

        fclose($handle);
    }

    // @todo - broadcast methods

    public function prepare(array &$shared): ?array
    {

        $prev = $this->core_loads?->prev ?? [];

        return [
            'gpu_load' => $this->runtimes['gpu_load']->run(fn () => GetGPULoad::run())->value(),
            'cpu_temp' => $this->runtimes['cpu_temp']->run(fn () => GetCPUTemp::run())->value(),
            'disks' => $this->runtimes['disks']->run(fn () => GetMountedDiskInfo::run())->value(),
            'memory_info' => $this->runtimes['memory_info']->run(fn () => GetMemoryInfo::run())->value(),
            'core_loads' => $this->runtimes['core_loads']->run(fn () => GetCPUCoreLoads::run($prev))->value(),
        ];
    }

    public function execute(?array $payload = null): ?array
    {
        if ($payload === null) {
            return null;
        }

        $results = [
            'gpu_load' => null,
            'cpu_temp' => null,
            'disks' => null,
            'memory_info' => null,
            'core_loads' => null,
        ];

        if ($payload['gpu_load'] !== $this->gpu_load) {
            $results['gpu_load'] = $payload['gpu_load'];
        }

        if ($payload['cpu_temp'] !== $this->cpu_temp) {
            $results['cpu_temp'] = $payload['cpu_temp'];
        }

        $new_disks = array_map(fn ($d) => $d->toArray(), $payload['disks'] ?? []);
        $old_disks = array_map(fn ($d) => $d->toArray(), $this->disks);
        if ($new_disks !== $old_disks) {
            $results['disks'] = $payload['disks'];
        }

        if ($payload['memory_info']?->toArray() !== $this->memory_info?->toArray()) {
            $results['memory_info'] = $payload['memory_info'];
        }

        $new_loads = $payload['core_loads'];
        $old_loads = $this->core_loads;
        if ($new_loads?->cpu_load !== $old_loads?->cpu_load || $new_loads?->cpu_cores !== $old_loads?->cpu_cores) {
            $results['core_loads'] = $new_loads;
        }

        return $results;
    }

    public function finish(?array $exec_result, ?array $prep_result, array &$shared): static
    {
        if ($prep_result === null) {
            return $this;
        }

        $this->gpu_load = $prep_result['gpu_load'] ?? $this->gpu_load;
        $this->cpu_temp = $prep_result['cpu_temp'] ?? $this->cpu_temp;
        $this->disks = $prep_result['disks'] ?? $this->disks;
        $this->memory_info = $prep_result['memory_info'] ?? $this->memory_info;
        $this->core_loads = $prep_result['core_loads'] ?? $this->core_loads;

        $delta = $shared['delta_time'] ?? 0.0;

        $this->broadcastAccumulator += $delta;
        $this->ramBroadcastAccumulator += $delta;
        $this->hddBroadcastAccumulator += $delta;

        $has_cpu_change = $exec_result['cpu_temp'] !== null || $exec_result['core_loads'] !== null;

        try {
            if ($has_cpu_change) {
                $this->logCpu();

                if ($this->broadcastAccumulator >= self::BROADCAST_COOLDOWN) {
                    CPUStatsChanged::dispatch($exec_result['cpu_temp'], $exec_result['core_loads']);
                    $this->broadcastAccumulator = 0.0;
                }
            }

            if ($exec_result['gpu_load'] !== null) {
                $this->logGpu();
            }

            if ($exec_result['memory_info'] !== null) {
                $this->logRam();

                if ($this->ramBroadcastAccumulator >= self::BROADCAST_COOLDOWN) {
                    RAMStatsChanged::dispatch($exec_result['memory_info']);
                    $this->ramBroadcastAccumulator = 0.0;
                }
            }

            if ($exec_result['disks'] !== null) {
                $this->logHdd();

                if ($this->hddBroadcastAccumulator >= self::BROADCAST_COOLDOWN) {
                    HDDStatsChanged::dispatch($exec_result['disks']);
                    $this->hddBroadcastAccumulator = 0.0;
                }
            }
        } catch (\Exception $e) {
            error_log('Skipping the rest of the system monitoring.');
        }

        return $this;
    }

    public static function start(array $settings): static
    {
        return new self($settings);
    }
}
