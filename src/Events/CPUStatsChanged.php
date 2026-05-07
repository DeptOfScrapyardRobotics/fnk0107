<?php

namespace DeptOfScrapyardRobotics\FNK0107\Events;

use DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats\CPUCoreLoads;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CPUStatsChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly ?float $temp,
        public readonly ?CPUCoreLoads $core_loads
    ) {
        //
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('system-stats'),
        ];
    }
}
