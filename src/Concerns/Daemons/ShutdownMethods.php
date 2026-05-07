<?php

namespace DeptOfScrapyardRobotics\FNK0107\Concerns\Daemons;

use parallel\Channel;

trait ShutdownMethods
{
    protected bool $is_shutdown = false;

    protected function provisionShutdown(): void
    {
        pcntl_signal(SIGTERM, function (): void {
            $this->is_shutdown = true;
        });
        pcntl_signal(SIGINT, function (): void {
            $this->is_shutdown = true;
        });
    }

    protected function windDown(): void
    {
        pcntl_signal_dispatch();
        usleep(config('pironman5.daemon_eow_delay', 250000));
    }

    protected function checkShutdownStatus(): bool
    {
        $shutdown_channel = Channel::open('shut-down');

        if (! $this->is_shutdown) {
            $shutdown_channel->send([]);
            return false;
        }

        $this->info('Shutdown signal received — stopping services...');

        // @todo - $this->forceShutOffGPIOFans()
        // @todo - $this->forceShutOffGPIOFanLights()
        $shutdown_channel->send(['now' => true]);
        $this->info('Waiting for thread to finishing shutting down...');
        $shutdown_channel->recv();
        $this->info('Alright, Closing the channel...');
        $shutdown_channel->close();

        return true;
    }
}
