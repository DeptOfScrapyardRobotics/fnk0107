<?php

namespace DeptOfScrapyardRobotics\FNK0107\Contracts\Services\Daemon;

interface DaemonService
{
    public static function start(array $settings): static;

    public function prepare(array &$shared): ?array;

    public function execute(?array $payload = null): ?array;

    public function finish(?array $exec_result, ?array $prep_result, array &$shared): static;
}
