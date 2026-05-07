<?php

namespace DeptOfScrapyardRobotics\FNK0107\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('fnk0107:service:restart
    {--service-name=fnk0107 : The systemd service unit name (without .service)}
')]
#[Description('Restart the fnk0107 daemon systemd service')]
class RestartDaemonCommand extends Command
{
    public function handle(): int
    {
        $service_name = $this->option('service-name');

        exec("systemctl is-enabled --quiet {$service_name} 2>/dev/null", result_code: $enabled);

        if ($enabled !== 0) {
            $this->error("Service '{$service_name}' is not registered. Run fnk0107:service:register first.");
            return self::FAILURE;
        }

        $this->line("  Restarting <comment>{$service_name}</comment>...");
        exec("sudo systemctl restart {$service_name} 2>&1", $output, $code);

        if ($code !== 0) {
            $this->error("Failed to restart '{$service_name}':");
            $this->warn(implode("\n", $output));
            return self::FAILURE;
        }

        $this->info("Service '{$service_name}' restarted successfully.");

        return self::SUCCESS;
    }
}
