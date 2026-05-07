<?php

namespace DeptOfScrapyardRobotics\FNK0107\Concerns\Daemons;

use Symfony\Component\Process\Process;

trait DaemonWebServices
{
    protected ?Process $octane_process = null;
    protected ?Process $reverb_process = null;

    protected function bootstrapWebServices(): void
    {
        $this->provisionReverbServer();
        $this->provisionOctaneServer();
    }

    protected function provisionOctaneServer(): void
    {
        $this->info('Starting Octane server...');

        $this->octane_process = new Process([
            PHP_BINARY, 'artisan', 'octane:start',
            '--server=frankenphp',
            '--port='.config('octane.port', 8000),
            '--no-interaction',
        ], base_path());

        $this->octane_process->start(function (string $type, string $output): void {
            $this->output->write($output);
        });

        $this->info('Octane server started (PID '.$this->octane_process->getPid().').');
    }

    protected function provisionReverbServer(): void
    {
        $this->info('Starting Reverb WebSocket server...');

        $this->reverb_process = new Process([
            PHP_BINARY, 'artisan', 'reverb:start',
            '--host='.config('reverb.servers.reverb.host', '0.0.0.0'),
            '--port='.config('reverb.servers.reverb.port', 8080),
            '--no-interaction',
        ], base_path());

        $this->reverb_process->start(function (string $type, string $output): void {
            $this->output->write($output);
        });

        $this->info('Reverb server started (PID '.$this->reverb_process->getPid().').');
        sleep(2);
    }

    protected function executeWebServiceManagement(): void
    {
        if ($this->octane_process && ! $this->octane_process->isRunning()) {
            $this->restartProcess('Octane', $this->octane_process, fn () => $this->provisionOctaneServer());
        }

        if ($this->reverb_process && ! $this->reverb_process->isRunning()) {
            $this->restartProcess('Reverb', $this->reverb_process, fn () => $this->provisionReverbServer());
        }
    }

    protected function restartProcess(string $name, ?Process &$process, callable $provisioner): void
    {
        $this->warn("$name process died unexpectedly — restarting...");
        $provisioner();
    }
}
