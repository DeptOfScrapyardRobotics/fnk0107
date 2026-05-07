<?php

namespace DeptOfScrapyardRobotics\FNK0107\DTO\Fans;

use Spatie\LaravelData\Data;

class ExhaustFan extends Data
{
    public function __construct(
        public readonly bool $fan_on = false,
        public readonly bool $fan_light_on = false,
        public readonly bool $fan_light_follow = true,
    ) {}
}
