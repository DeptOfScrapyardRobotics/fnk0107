<?php

namespace DeptOfScrapyardRobotics\FNK0107\Events;

use DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats\MemoryInfo;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RAMStatsChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly MemoryInfo $memory_info
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('system-stats'),
        ];
    }
}
