<?php

namespace DeptOfScrapyardRobotics\FNK0107\CaseFans;

use ScrapyardIO\I2C\Exceptions\I2CException;

class CaseFansControlI2CConnectionBuilder extends CaseFansControlConnectionBuilder
{
    public ?int $master = 1;

    public int $slave_address = 0x21;

    public function __construct() {}

    public function master(int $master): static
    {
        $this->master = $master;

        return $this;
    }

    public function slave(int $slave_address): static
    {
        $this->slave_address = $slave_address;

        return $this;
    }

    /**
     * @return CaseFansControl
     * @throws CaseFansControlException
     * @throws I2CException
     */
    public function build(): CaseFansControl
    {
        if (empty($this->master)) {
            throw CaseFansControlException::missingMaster();
        }
        if (empty($this->slave_address)) {
            throw CaseFansControlException::missingSlaveAddress();
        }

        $driver = new CaseFanDriver($this->master, $this->slave_address);

        return new CaseFansControl($driver);
    }
}
