<?php

namespace DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats;

class MemoryInfo extends SystemStats
{
    public function __construct(
        public readonly float $total_bytes,
        public readonly float $available_bytes,
        public readonly float $used_bytes,
        public readonly float $total_gb,
        public readonly float $used_gb,
        public readonly float $percent_used,
    ) {}
}
