<?php

namespace DeptOfScrapyardRobotics\FNK0107\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FanStatsChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly int $exhaust_fans_duty_cycle = 0,
        public readonly int $exhaust_fan_1_rpm = 0,
        public readonly int $exhaust_fan_2_rpm = 0,
        public readonly int $intake_fans_duty_cycle = 0,
        public readonly int $intake_fan_1_rpm = 0,
        public readonly int $intake_fan_2_rpm = 0,
        public readonly int $fans_frequency_hz = 0,
        public readonly int $led_mode = 4,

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
            new Channel('fan-stats'),
        ];
    }
}
