<?php

namespace DeptOfScrapyardRobotics\FNK0107\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('fnk0107:service:register
    {--service-name=fnk0107 : The systemd service unit name (without .service)}
    {--user= : The OS user to run the service as (defaults to the current user)}
    {--php= : Path to the PHP binary (defaults to the binary running this command)}
    {--start : Also start the service immediately after registering}
')]
#[Description('Register the FNK0107 daemon as a systemd service')]
class RegisterDaemonCommand extends Command
{
    public function handle(): int
    {
        $service_name = $this->option('service-name');
        $user = $this->option('user') ?: $this->resolveCurrentUser();
        $php = $this->option('php') ?: PHP_BINARY;
        $artisan = base_path('artisan');
        $unit_path = "/etc/systemd/system/{$service_name}.service";

        $unit = $this->buildUnitFile($service_name, $user, $php, $artisan);

        $this->info("Service unit file: {$unit_path}");
        $this->newLine();
        $this->line($unit);
        $this->newLine();

        if (! $this->confirm('Write this unit file and enable the service?', true)) {
            $this->warn('Aborted.');
            return self::FAILURE;
        }

        if (! $this->writeUnitFile($unit_path, $unit)) {
            $this->error("Failed to write {$unit_path}. Try running this command with sudo.");
            return self::FAILURE;
        }

        $this->runSudo('systemctl daemon-reload');
        $this->runSudo("systemctl enable {$service_name}");

        $this->info("Service '{$service_name}' registered and enabled.");

        if ($this->option('start')) {
            $this->runSudo("systemctl start {$service_name}");
            $this->info("Service '{$service_name}' started.");
        } else {
            $this->line("Run <comment>sudo systemctl start {$service_name}</comment> to start it now.");
        }

        return self::SUCCESS;
    }

    private function buildUnitFile(string $service_name, string $user, string $php, string $artisan): string
    {
        $description = ucfirst(str_replace(['-', '_'], ' ', $service_name)).' Daemon';
        $working_dir = base_path();

        return implode("\n", [
            '[Unit]',
            "Description={$description}",
            'After=network.target',
            '',
            '[Service]',
            'Type=simple',
            "User={$user}",
            "WorkingDirectory={$working_dir}",
            "ExecStart={$php} {$artisan} fnk0107:go2",
            'Restart=on-failure',
            'RestartSec=5',
            'KillSignal=SIGTERM',
            'TimeoutStopSec=10',
            '',
            '[Install]',
            'WantedBy=multi-user.target',
            '',
        ]);
    }

    private function writeUnitFile(string $path, string $content): bool
    {
        $escaped = escapeshellarg($content);
        $escaped_path = escapeshellarg($path);

        exec("echo {$escaped} | sudo tee {$escaped_path} > /dev/null 2>&1", result_code: $code);

        return $code === 0;
    }

    private function runSudo(string $command): void
    {
        $this->line("  <fg=gray>$ sudo {$command}</>");
        exec("sudo {$command} 2>&1", $output, $code);

        if ($code !== 0) {
            $this->warn(implode("\n", $output));
        }
    }

    private function resolveCurrentUser(): string
    {
        if (function_exists('posix_geteuid')) {
            $info = posix_getpwuid(posix_geteuid());
            if (isset($info['name'])) {
                return $info['name'];
            }
        }

        return get_current_user();
    }
}
