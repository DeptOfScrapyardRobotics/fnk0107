<?php

namespace DeptOfScrapyardRobotics\FNK0107\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HDDStatsChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly array $disks
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('system-stats'),
        ];
    }
}
