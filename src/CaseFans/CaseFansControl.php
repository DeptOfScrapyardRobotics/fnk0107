<?php

namespace DeptOfScrapyardRobotics\FNK0107\CaseFans;

use DeptOfScrapyardRobotics\FNK0107\Concerns\DeviceFan\DeviceFanAPI;
use DeptOfScrapyardRobotics\FNK0107\Enums\LedMode;

class CaseFansControl
{
    use DeviceFanAPI;

    public function __construct(
        public readonly CaseFanDriver $driver
    ) {}

    public function intakeFanSpeed(?int $speed = null): array
    {
        if ($speed !== null) {
            $current = $this->getFanDutyCycle();
            $this->setFanDutyCycle($speed, $current[1], $current[2]);
        }

        $speeds = $this->getMotorSpeeds();

        return [
            'duty' => $this->getFanDutyCycle()[0],
            'fan0' => $speeds[0],
            'fan1' => $speeds[1],
        ];
    }

    public function exhaustFanSpeed(?int $speed = null): array
    {
        if ($speed !== null) {
            $current = $this->getFanDutyCycle();
            $this->setFanDutyCycle($current[0], $speed, $current[2]);
        }

        $speeds = $this->getMotorSpeeds();

        return [
            'duty' => $this->getFanDutyCycle()[1],
            'fan2' => $speeds[2],
            'fan3' => $speeds[3],
        ];
    }

    public function caseTemp(bool $farenheit = false): float
    {
        $celsius = (float) $this->getTemp();

        return $farenheit ? ($celsius * 9 / 5) + 32 : $celsius;
    }

    public function ledsOff(): static
    {
        $this->setLedMode(LedMode::OFF);
        return $this;
    }

    public function ledsStatic(int $r = 0, int $g = 0, int $b = 0): static
    {
        $this->setLedMode(LedMode::STATIC);
        $this->setAllLedColor($r, $g, $b);
        return $this;
    }

    public function ledsFollowing(): static
    {
        $this->setLedMode(LedMode::FOLLOWING);
        return $this;
    }

    public function ledsBreathing(int $r = 0, int $g = 0, int $b = 0): static
    {
        $this->setLedMode(LedMode::BREATHING);
        $this->setAllLedColor($r, $g, $b);
        return $this;
    }

    public function ledsRainbow(): static
    {
        $this->setLedMode(LedMode::RAINBOW);
        return $this;
    }

    public function command(int $command, array|int|null $data = null): int
    {
        $results = 1;

        if (is_int($data)) {
            $results = 2;
        } elseif (is_array($data)) {
            $results += count($data);
        }

        $this->driver->sendCommand($command, $data);

        return $results;
    }

    public function boot(): static
    {
        $this->setFanMode();
        $this->setFanFrequency();
        $this->setFanDutyCycle();
        $this->setPowerOnSwitch();

        return $this;
    }

    /**
     * @throws CaseFansControlException
     */
    public static function driver(string $driver = 'i2c'): CaseFansControlConnectionBuilder
    {
        return match ($driver) {
            'i2c' => new CaseFansControlI2CConnectionBuilder,
            default => throw CaseFansControlException::invalidConnectionDriver($driver),
        };
    }
}
