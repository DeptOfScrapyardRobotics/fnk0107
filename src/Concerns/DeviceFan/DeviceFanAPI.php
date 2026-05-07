<?php

namespace DeptOfScrapyardRobotics\FNK0107\Concerns\DeviceFan;

use DeptOfScrapyardRobotics\FNK0107\CaseFans\FanDeviceCommandRegister;
use DeptOfScrapyardRobotics\FNK0107\Enums\LedMode;

trait DeviceFanAPI
{
    // -------------------------------------------------------------------------
    // Fan control
    // -------------------------------------------------------------------------

    public function setFanMode(int $mode = 1): void
    {
        $this->command(FanDeviceCommandRegister::FAN_MODE->value, $mode);
    }

    public function setFanFrequency(int $hz = 50000): void
    {
        $this->command(FanDeviceCommandRegister::FAN_FREQUENCY->value, [
            $hz & 0xFF,
            ($hz >> 8) & 0xFF,
            ($hz >> 16) & 0xFF,
            ($hz >> 24) & 0xFF,
        ]);
    }

    public function setFanDutyCycle(int $ch0 = 0, int $ch1 = 0, int $ch2 = 0): void
    {
        $this->command(FanDeviceCommandRegister::FAN_DUTY->value, [$ch0, $ch1, $ch2]);
    }

    public function setFanThreshold(int $low = 30, int $high = 50, int $schmitt = 3): void
    {
        $this->command(FanDeviceCommandRegister::FAN_THRESHOLD->value, [$low, $high, $schmitt]);
    }

    public function setFanTempModeSpeed(int $low = 75, int $mid = 125, int $high = 175): void
    {
        $this->command(FanDeviceCommandRegister::FAN_TEMP_MODE_SPEED->value, [$low, $mid, $high]);
    }

    public function setFanPiFollowing(int $min = 0, int $max = 150): void
    {
        $this->command(FanDeviceCommandRegister::FAN_PI_FOLLOWING->value, [$min, $max]);
    }

    public function setPowerOnSwitch(bool $flag = true): void
    {
        $this->command(FanDeviceCommandRegister::FAN_POWER_SWITCH->value, $flag ? 0x01 : 0x00);
    }

    public function setPowerOnCheck(bool $flag = true): void
    {
        $this->command(FanDeviceCommandRegister::POWER_ON_CHECK->value, $flag ? 0x01 : 0x00);
    }

    // -------------------------------------------------------------------------
    // LED control
    // -------------------------------------------------------------------------

    public function setLedMode(LedMode $mode = LedMode::RAINBOW): void
    {
        $this->command(FanDeviceCommandRegister::LED_MODE->value, $mode->value);
    }

    public function setAllLedColor(int $r = 0, int $g = 0, int $b = 0): void
    {
        $this->command(FanDeviceCommandRegister::LED_ALL->value, [$r, $g, $b]);
    }

    public function setLedColor(int $id, int $r = 0, int $g = 0, int $b = 0): void
    {
        $this->command(FanDeviceCommandRegister::LED_SPECIFIED->value, [$id, $r, $g, $b]);
    }

    // -------------------------------------------------------------------------
    // Persistence
    // -------------------------------------------------------------------------

    public function saveFlash(): void
    {
        $this->command(FanDeviceCommandRegister::SAVE_FLASH->value, 0x01);
    }

    // -------------------------------------------------------------------------
    // Reads
    // -------------------------------------------------------------------------

    public function getFanMode(): int
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_FAN_MODE, 1)[0];
    }

    public function getFanFrequency(): int
    {
        $b = $this->driver->read(FanDeviceCommandRegister::READ_FAN_FREQUENCY, 4);
        return ($b[3] << 24) | ($b[2] << 16) | ($b[1] << 8) | $b[0];
    }

    public function getFanDutyCycle(): array
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_FAN_DUTY, 3);
    }

    public function getFanThreshold(): array
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_FAN_THRESHOLD, 3);
    }

    public function getFanTempModeSpeed(): array
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_FAN_TEMP_MODE_SPEED, 3);
    }

    public function getFanPiFollowing(): array
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_FAN_PI_FOLLOWING, 2);
    }

    public function getFanPowerSwitch(): bool
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_FAN_POWER_SWITCH, 1)[0] === 0x01;
    }

    public function getMotorSpeeds(): array
    {
        $buf = $this->driver->read(FanDeviceCommandRegister::READ_MOTOR_SPEED, 10);
        return array_map(
            fn (int $i) => ($buf[$i * 2 + 1] << 8) | $buf[$i * 2],
            range(0, 4)
        );
    }

    public function getTemp(): int
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_TEMP, 1)[0];
    }

    public function getLedMode(): int
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_LED_MODE, 1)[0];
    }

    public function getAllLedColors(): array
    {
        return $this->driver->read(FanDeviceCommandRegister::READ_LED_ALL, 18);
    }

    public function getLedColor(int $id): array
    {
        $this->command(FanDeviceCommandRegister::LED_SPECIFIED->value, $id);
        return $this->driver->conn()->read(3);
    }

    public function getBrand(): string
    {
        $bytes = $this->driver->read(FanDeviceCommandRegister::READ_BRAND, 9);
        return trim(implode('', array_map('chr', array_filter($bytes))));
    }

    public function getVersion(): string
    {
        $bytes = $this->driver->read(FanDeviceCommandRegister::READ_VERSION, 14);
        return trim(implode('', array_map('chr', array_filter($bytes))));
    }
}
