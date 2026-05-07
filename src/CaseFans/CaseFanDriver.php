<?php

namespace DeptOfScrapyardRobotics\FNK0107\CaseFans;

use ScrapyardIO\I2C\Exceptions\I2CException;
use ScrapyardIO\I2C\I2C;
use ScrapyardIO\I2C\I2CConnection;

class CaseFanDriver
{
    protected I2C $i2c;

    protected ?I2CConnection $connection = null;

    /**
     * @throws I2CException
     */
    public function __construct(
        public readonly int $master,
        public readonly int $slave_address
    ) {
        $this->i2c        = new I2C($this->master);
        $this->connection = $this->i2c->claimSlave($this->slave_address);
    }

    public function sendCommand(int $command, array|int|null $data = null): void
    {
        $payload = [$command];
        if (is_int($data)) {
            $data = [$data];
        }
        if (is_array($data)) {
            $payload = array_merge($payload, $data);
        }

        $this->connection->write($payload);
    }

    public function read(FanDeviceCommandRegister $register, int $length): array
    {
        $this->sendCommand($register->value);
        return $this->connection->read($length);
    }

    public function conn(): I2CConnection
    {
        return $this->connection;
    }
}
