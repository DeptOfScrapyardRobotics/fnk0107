<?php

namespace DeptOfScrapyardRobotics\FNK0107\Console\Commands;

use DeptOfScrapyardRobotics\FNK0107\Concerns\Daemons\ParallelDaemonWebServices;
use DeptOfScrapyardRobotics\FNK0107\Concerns\Daemons\ShutdownMethods;
use DeptOfScrapyardRobotics\FNK0107\Contracts\Services\Daemon\DaemonService;
use DeptOfScrapyardRobotics\FNK0107\Services\Daemon\SystemMonitorService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('fnk0107:go2')]
#[Description('Start the FNK0107 Daemon, API Services and Websocket Server')]
class StartParallelDaemonCommand extends Command
{
    use ParallelDaemonWebServices, ShutdownMethods;

    protected ?SystemMonitorService $system_monitor = null;

    /** @var DaemonService[] */
    protected array $services = [];

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $this->provisionShutdown();
        $this->bootstrapWebServices();

        // @todo - GPIOFanService::class
        foreach (config('fnk0107.services') as $name => $service) {
            $this->services[$name] = $service['class']::start($service['settings']);
        }

        $this->loop();
        $this->warn('fin.');
    }

    protected function executeIncomingRequests(): void
    {
        foreach ($this->services as $name => $service) {
            $service->handleRequests();
        }
    }

    protected function executeServices(float $delta_time): void
    {
        $shared = [
            'tick_time' => microtime(true),
            'delta_time' => $delta_time,
        ];

        foreach ($this->services as $name => $service) {
            $prep_result = $service->prepare($shared);
            $exec_result = $service->execute($prep_result);
            $this->services[$name] = $service->finish($exec_result, $prep_result, $shared);
        }
    }

    private function loop(): void
    {
        $frame_budget_us = (int) round(1_000_000 / config('fnk0107.daemon_hz', 120));
        $last_tick_at = microtime(true);

        while (true) {
            $tick_start = microtime(true);
            $delta_time = $tick_start - $last_tick_at;
            $last_tick_at = $tick_start;

            // @todo - work goes here
            $this->executeIncomingRequests();
            $this->executeServices($delta_time);
            // $this->executeWebServiceManagement();

            pcntl_signal_dispatch();

            if ($this->checkShutdownStatus()) {
                break;
            }

            $elapsed_us = (int) ((microtime(true) - $tick_start) * 1_000_000);
            $remaining_us = $frame_budget_us - $elapsed_us;

            if ($remaining_us > 0) {
                usleep($remaining_us);
            }
        }

        $this->web_runtime->close();
        $this->info('All done!');

    }
}
