<?php

namespace DeptOfScrapyardRobotics\FNK0107\Services\Daemon;

use DeptOfScrapyardRobotics\FNK0107\Contracts\Services\Daemon\DaemonService as DaemonServiceContract;

abstract class DaemonService implements DaemonServiceContract
{
    public function __construct(
        public readonly array $settings
    ) {}

    abstract public static function start(array $settings): static;

    public function handleRequests(): void {}

    public function prepare(array &$shared): ?array
    {
        return null;
    }

    public function execute(?array $payload = null): ?array
    {
        return null;
    }

    public function finish(?array $exec_result, ?array $prep_result, array &$shared): static
    {
        return $this;
    }
}
