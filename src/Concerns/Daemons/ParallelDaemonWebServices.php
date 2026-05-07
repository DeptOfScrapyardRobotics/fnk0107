<?php

namespace DeptOfScrapyardRobotics\FNK0107\Concerns\Daemons;

use DeptOfScrapyardRobotics\FNK0107\Services\Daemon\WebServiceManagerService;
use parallel\Channel;
use parallel\Runtime;
use parallel\Channel\Error\Closed;

trait ParallelDaemonWebServices
{
    protected ?Runtime $web_runtime = null;

    protected function bootstrapWebServices(): void
    {
        $this->web_runtime = new Runtime(base_path('vendor/autoload.php'));
        $shutdown_channel = Channel::make('shut-down', 1);

        $this->web_runtime->run(self::spawn(...), [
            base_path(),
            config('reverb.servers.reverb.host', '0.0.0.0'),
            config('reverb.servers.reverb.port', 8080),
            config('octane.port', 8000),
            $shutdown_channel,
        ]);
        sleep(2);
    }

    protected static function spawn(string $base_path, string $reverb_host, int $reverb_port, int $octane_port, Channel $shutdown_channel): void
    {
        $service = new WebServiceManagerService($base_path, $reverb_host, $reverb_port, $octane_port);
        try {
            while (true) {
                if ($msg = $shutdown_channel->recv()) {
                    if (isset($msg['now'])) {
                        error_log('Time to kill the two services');
                        $service->stopProcesses();
                        $shutdown_channel->send([]);
                        break;
                    }
                } else {
                    $service->executeWebServiceManagement();
                    sleep(1);
                }
            }
        } catch (Closed $e) {
            error_log('Attempting Time to kill the two services from the exception');
            $service->stopProcesses();
        }

    }
}
