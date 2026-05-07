<?php

namespace DeptOfScrapyardRobotics\FNK0107\CaseFans;

use Exception;

class CaseFansControlException extends Exception
{
    public static function invalidConnectionDriver(string $driver): static
    {
        return new static("Invalid Connection Driver - {$driver}");
    }

    public static function invalidSlaveAddress(int $address): static
    {
        return new static("Invalid Slave Address - {$address}");
    }

    public static function missingMaster(): static
    {
        return new static('Missing Master Location');
    }

    public static function missingSlaveAddress(): static
    {
        return new static('Missing Slave Address');
    }
}
