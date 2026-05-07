<?php

namespace DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats;

class CPUCoreLoads extends SystemStats
{
    public function __construct(
        /** Overall average load across all cores (0–100). */
        public readonly float $cpu_load,
        /** Per-core load percentages indexed by core number (0–100 each). */
        public readonly array $cpu_cores,
        /**
         * Current /proc/stat snapshot keyed by core name.
         * Pass this back as the `prev` request parameter on the next poll
         * so the action can calculate a meaningful delta.
         * Shape: ['cpu0' => ['idle' => int, 'total' => int], ...]
         */
        public readonly array $prev,
    ) {}
}
