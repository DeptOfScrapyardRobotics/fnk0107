<?php

namespace DeptOfScrapyardRobotics\FNK0107\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('fnk0107:service:unregister
    {--service-name=fnk0107 : The systemd service unit name (without .service)}
    {--force : Skip the confirmation prompt}
')]
#[Description('Stop, disable, and remove the fnk0107 daemon systemd service')]
class UnregisterDaemonCommand extends Command
{
    public function handle(): int
    {
        $service_name = $this->option('service-name');
        $unit_path = "/etc/systemd/system/{$service_name}.service";

        if (! $this->option('force') && ! $this->confirm("Stop, disable, and remove '{$service_name}'?", false)) {
            $this->warn('Aborted.');
            return self::FAILURE;
        }

        $this->stopService($service_name);
        $this->disableService($service_name);
        $this->removeUnitFile($unit_path);
        $this->runSudo('systemctl daemon-reload');
        $this->runSudo('systemctl reset-failed');

        $this->info("Service '{$service_name}' has been removed.");

        return self::SUCCESS;
    }

    private function stopService(string $service_name): void
    {
        exec("systemctl is-active --quiet {$service_name} 2>/dev/null", result_code: $active);

        if ($active === 0) {
            $this->line("  Stopping <comment>{$service_name}</comment>...");
            $this->runSudo("systemctl stop {$service_name}");
        } else {
            $this->line("  <fg=gray>{$service_name} is not running — skipping stop.</>");
        }
    }

    private function disableService(string $service_name): void
    {
        exec("systemctl is-enabled --quiet {$service_name} 2>/dev/null", result_code: $enabled);

        if ($enabled === 0) {
            $this->line("  Disabling <comment>{$service_name}</comment>...");
            $this->runSudo("systemctl disable {$service_name}");
        } else {
            $this->line("  <fg=gray>{$service_name} is not enabled — skipping disable.</>");
        }
    }

    private function removeUnitFile(string $path): void
    {
        if (! file_exists($path)) {
            $this->line("  <fg=gray>Unit file {$path} not found — skipping removal.</>");
            return;
        }

        $this->line("  Removing <comment>{$path}</comment>...");
        $this->runSudo("rm -f ".escapeshellarg($path));
    }

    private function runSudo(string $command): void
    {
        $this->line("  <fg=gray>$ sudo {$command}</>");
        exec("sudo {$command} 2>&1", $output, $code);

        if ($code !== 0) {
            $this->warn(implode("\n", $output));
        }
    }
}
