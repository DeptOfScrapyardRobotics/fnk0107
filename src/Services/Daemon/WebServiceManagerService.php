<?php

namespace DeptOfScrapyardRobotics\FNK0107\Services\Daemon;

use Symfony\Component\Process\Process;

class WebServiceManagerService
{
    protected ?Process $octane_process = null;

    protected ?Process $reverb_process = null;

    public function __construct(
        public readonly string $base_path,
        public readonly string $reverb_host,
        public readonly int $reverb_port,
        public readonly int $octane_port,
    ) {
        $this->provisionReverbServer();
        $this->provisionOctaneServer();
    }

    protected function provisionOctaneServer(): void
    {
        error_log('Starting Octane server...');

        $this->octane_process = new Process([
            PHP_BINARY, 'artisan', 'octane:start',
            '--server=frankenphp',
            '--port='.$this->octane_port,
            '--no-interaction',
        ], $this->base_path);

        $this->octane_process->start(function (string $type, string $output): void {
            error_log($output);
        });

        error_log('Octane server started (PID '.$this->octane_process->getPid().').');
    }

    protected function provisionReverbServer(): void
    {
        error_log('Starting Reverb WebSocket server...');

        $this->reverb_process = new Process([
            PHP_BINARY, 'artisan', 'reverb:start',
            '--host='.$this->reverb_host,
            '--port='.$this->reverb_port,
            '--no-interaction',
        ], $this->base_path);

        $this->reverb_process->start(function (string $type, string $output): void {
            error_log($output);
        });

        error_log('Reverb server started (PID '.$this->reverb_process->getPid().').');
        sleep(2);
    }

    public function executeWebServiceManagement(): void
    {
        if ($this->reverb_process && ! $this->reverb_process->isRunning()) {
            $this->restartProcess('Reverb', $this->reverb_process, fn () => $this->provisionReverbServer());
        }

        if ($this->octane_process && ! $this->octane_process->isRunning()) {
            $this->restartProcess('Octane', $this->octane_process, fn () => $this->provisionOctaneServer());
        }
    }

    public function stopProcesses(): void
    {
        if ($this->octane_process && $this->octane_process->isRunning()) {
            error_log('Stopping Octane Server');
            $this->octane_process->stop(3);
            error_log('Octane server stopped.');
            $this->octane_process = null;
        }

        if ($this->reverb_process) {
            error_log('Stopping Reverb Server');
            $this->reverb_process->stop(3);
            error_log('Reverb server stopped.');
            $this->reverb_process = null;
        }

    }

    protected function restartProcess(string $name, ?Process &$process, callable $provisioner): void
    {
        error_log("$name process died unexpectedly — restarting...");
        $provisioner();
    }
}
