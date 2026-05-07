<?php

namespace DeptOfScrapyardRobotics\FNK0107\Services\Daemon;

use DeptOfScrapyardRobotics\FNK0107\Actions\Daemon\StartUp\StartFanMonitorService;
use DeptOfScrapyardRobotics\FNK0107\CaseFans\CaseFansControl;
use DeptOfScrapyardRobotics\FNK0107\CaseFans\CaseFansControlException;
use DeptOfScrapyardRobotics\FNK0107\Enums\LedMode;
use DeptOfScrapyardRobotics\FNK0107\Events\FanStatsChanged;
use Illuminate\Support\Facades\Cache;
use ScrapyardIO\I2C\Exceptions\I2CException;

class FanMonitorService extends DaemonService
{
    protected const float BROADCAST_COOLDOWN = 0.5;

    protected float $broadcastAccumulator = self::BROADCAST_COOLDOWN;

    protected ?CaseFansControl $case_fans_control = null;

    protected int $exhaust_fans_duty_cycle = 0;

    protected int $prev_exhaust_fans_duty_cycle = 0;

    protected int $exhaust_fan_1_rpm = 0;

    protected int $exhaust_fan_2_rpm = 0;

    protected int $intake_fans_duty_cycle = 0;

    protected int $prev_intake_fans_duty_cycle = 0;

    protected int $intake_fan_1_rpm = 0;

    protected int $intake_fan_2_rpm = 0;

    protected int $fans_frequency_hz = 0;

    protected bool $leds_on = true;

    protected LedMode $leds_mode = LedMode::RAINBOW;

    /**
     * @throws CaseFansControlException
     * @throws I2CException
     */
    public function __construct(array $settings)
    {
        parent::__construct($settings);
        $this->init();
    }

    /**
     * @throws CaseFansControlException
     * @throws I2CException
     */
    protected function init(): void
    {
        $this->case_fans_control = CaseFansControl::driver()->build()->boot();
        $this->fans_frequency_hz = $this->case_fans_control->getFanFrequency();

        $exhaust_stats = $this->case_fans_control->exhaustFanSpeed();
        $this->exhaust_fans_duty_cycle = $exhaust_stats['duty'];
        $this->exhaust_fan_1_rpm = $exhaust_stats['fan2'];
        $this->exhaust_fan_2_rpm = $exhaust_stats['fan3'];

        if ($exhaust_stats['duty'] == 0) {
            $this->case_fans_control->exhaustFanSpeed(128);
        }

        $intake_stats = $this->case_fans_control->intakeFanSpeed();
        $this->intake_fans_duty_cycle = $intake_stats['duty'];
        $this->intake_fan_1_rpm = $intake_stats['fan0'];
        $this->intake_fan_2_rpm = $intake_stats['fan1'];
        if ($intake_stats['duty'] == 0) {
            $this->case_fans_control->intakeFanSpeed(191);
        }

    }

    public function handleRequests(): void
    {
        [$exhaust_fan_on] = Cache::get('exhaust-fan', [$this->exhaust_fans_duty_cycle > 0]);

        if ((! $exhaust_fan_on) && ($this->exhaust_fans_duty_cycle > 0)) {
            $this->prev_exhaust_fans_duty_cycle = $this->exhaust_fans_duty_cycle;
            $stats = $this->case_fans_control->exhaustFanSpeed(0);
            $this->exhaust_fans_duty_cycle = $stats['duty'];
            $this->exhaust_fan_1_rpm = $stats['fan2'];
            $this->exhaust_fan_2_rpm = $stats['fan3'];

        } elseif ($exhaust_fan_on) {
            if ($this->exhaust_fans_duty_cycle == 0) {
                $this->exhaust_fans_duty_cycle = $this->prev_exhaust_fans_duty_cycle;
                $stats = $this->case_fans_control->exhaustFanSpeed($this->exhaust_fans_duty_cycle);
                $this->exhaust_fans_duty_cycle = $stats['duty'];
                $this->exhaust_fan_1_rpm = $stats['fan2'];
                $this->exhaust_fan_2_rpm = $stats['fan3'];
            }

            $exhaust_speed = Cache::get('exhaust-fan-duty', $this->exhaust_fans_duty_cycle);
            if ($exhaust_speed != $this->exhaust_fans_duty_cycle) {
                $this->case_fans_control->exhaustFanSpeed($exhaust_speed);
            }
        }

        [$intake_fan_on] = Cache::get('intake-fan', [$this->intake_fans_duty_cycle > 0]);
        if ((! $intake_fan_on) && ($this->intake_fans_duty_cycle > 0)) {
            $this->prev_intake_fans_duty_cycle = $this->intake_fans_duty_cycle;
            $stats = $this->case_fans_control->intakeFanSpeed(0);
            $this->intake_fans_duty_cycle = $stats['duty'];
            $this->intake_fan_1_rpm = $stats['fan0'];
            $this->intake_fan_2_rpm = $stats['fan1'];
        } elseif ($intake_fan_on) {
            if ($this->intake_fans_duty_cycle == 0) {
                $this->intake_fans_duty_cycle = $this->prev_intake_fans_duty_cycle;
                $stats = $this->case_fans_control->intakeFanSpeed($this->intake_fans_duty_cycle);
                $this->intake_fans_duty_cycle = $stats['duty'];
                $this->intake_fan_1_rpm = $stats['fan0'];
                $this->intake_fan_2_rpm = $stats['fan1'];
            }

            $intake_speed = Cache::get('intake-fan-duty', $this->intake_fans_duty_cycle);
            if ($intake_speed != $this->intake_fans_duty_cycle) {
                $this->case_fans_control->intakeFanSpeed($intake_speed);
            }
        }

        [$leds_on, $led_mode] = Cache::get('leds', [$this->leds_on, LedMode::RAINBOW->value]);
        if ((! $leds_on) && ($this->leds_on)) {
            $this->case_fans_control->setLedMode(LedMode::OFF);
            $this->leds_on = false;
        } elseif ($leds_on) {
            if ((! $this->leds_on)) {
                $this->case_fans_control->setLedMode($this->leds_mode);
                $this->leds_on = true;
            }

            if (LedMode::from($led_mode) !== $this->leds_mode) {
                $this->case_fans_control->setLedMode(LedMode::from($led_mode));
            }

        }
    }

    public function prepare(array &$shared): ?array
    {
        $fans_frequency_hz = $this->case_fans_control->getFanFrequency();
        $exhaust_stats = $this->case_fans_control->exhaustFanSpeed();
        $intake_stats = $this->case_fans_control->intakeFanSpeed();

        return [
            'fan_frequency_hz' => $fans_frequency_hz,
            'exhaust_fans_duty_cycle' => $exhaust_stats['duty'],
            'exhaust_fan_1_rpm' => $exhaust_stats['fan2'],
            'exhaust_fan_2_rpm' => $exhaust_stats['fan3'],
            'intake_fans_duty_cycle' => $intake_stats['duty'],
            'intake_fan_1_rpm' => $intake_stats['fan0'],
            'intake_fan_2_rpm' => $intake_stats['fan1'],
            'led_mode' => $this->case_fans_control->getLedMode(),
        ];
    }

    public function execute(?array $payload = null): ?array
    {
        if ($payload === null) {
            return null;
        }

        $results = [
            'fan_frequency_hz' => null,
            'exhaust_fans_duty_cycle' => null,
            'exhaust_fan_1_rpm' => null,
            'exhaust_fan_2_rpm' => null,
            'intake_fans_duty_cycle' => null,
            'intake_fan_1_rpm' => null,
            'intake_fan_2_rpm' => null,
            'led_mode' => null,
        ];

        if ($payload['fan_frequency_hz'] != $this->fans_frequency_hz) {
            $results['fan_frequency_hz'] = $payload['fan_frequency_hz'];
        }

        if ($payload['exhaust_fans_duty_cycle'] != $this->exhaust_fans_duty_cycle) {
            $results['exhaust_fans_duty_cycle'] = $payload['exhaust_fans_duty_cycle'];
        }

        if ($payload['exhaust_fan_1_rpm'] != $this->exhaust_fan_1_rpm) {
            $results['exhaust_fan_1_rpm'] = $payload['exhaust_fan_1_rpm'];
        }

        if ($payload['exhaust_fan_1_rpm'] != $this->exhaust_fan_1_rpm) {
            $results['exhaust_fan_2_rpm'] = $payload['exhaust_fan_2_rpm'];
        }

        if ($payload['intake_fans_duty_cycle'] != $this->intake_fans_duty_cycle) {
            $results['intake_fans_duty_cycle'] = $payload['intake_fans_duty_cycle'];
        }

        if ($payload['intake_fan_1_rpm'] != $this->intake_fan_1_rpm) {
            $results['intake_fan_1_rpm'] = $payload['intake_fan_1_rpm'];
        }

        if ($payload['intake_fan_2_rpm'] != $this->intake_fan_2_rpm) {
            $results['intake_fan_2_rpm'] = $payload['intake_fan_2_rpm'];
        }

        if ($payload['led_mode'] != $this->leds_mode->value) {
            $results['led_mode'] = LedMode::from($payload['led_mode']);
        }

        return $results;
    }

    public function finish(?array $exec_result, ?array $prep_result, array &$shared): static
    {
        if ($prep_result === null) {
            return $this;
        }

        $this->fans_frequency_hz = $prep_result['fan_frequency_hz'] ?? $this->fans_frequency_hz;

        $this->exhaust_fans_duty_cycle = $prep_result['exhaust_fans_duty_cycle'] ?? $this->exhaust_fans_duty_cycle;
        $this->exhaust_fan_1_rpm = $prep_result['exhaust_fan_1_rpm'] ?? $this->exhaust_fan_1_rpm;
        $this->exhaust_fan_2_rpm = $prep_result['exhaust_fan_2_rpm'] ?? $this->exhaust_fan_2_rpm;

        $this->intake_fans_duty_cycle = $prep_result['intake_fans_duty_cycle'] ?? $this->intake_fans_duty_cycle;
        $this->intake_fan_1_rpm = $prep_result['intake_fan_1_rpm'] ?? $this->intake_fan_1_rpm;
        $this->intake_fan_2_rpm = $prep_result['intake_fan_2_rpm'] ?? $this->intake_fan_2_rpm;

        $this->leds_mode = is_int($prep_result['led_mode']) ? LedMode::from($prep_result['led_mode']) : $prep_result['led_mode'];

        $delta = $shared['delta_time'] ?? 0.0;

        $this->broadcastAccumulator += $delta;

        $has_any_change = false;
        foreach ($exec_result as $result) {
            if (! is_null($result)) {
                $has_any_change = true;
                break;
            }
        }

        if ($has_any_change) {
            if ($this->broadcastAccumulator >= self::BROADCAST_COOLDOWN) {
                FanStatsChanged::dispatch(
                    $prep_result['exhaust_fans_duty_cycle'],
                    $prep_result['exhaust_fan_1_rpm'],
                    $prep_result['exhaust_fan_2_rpm'],
                    $prep_result['intake_fans_duty_cycle'],
                    $prep_result['intake_fan_1_rpm'],
                    $prep_result['intake_fan_2_rpm'],
                    $prep_result['fan_frequency_hz'],
                    $prep_result['led_mode'],
                );
                $this->broadcastAccumulator = 0.0;
            }
        }

        return $this;
    }

    public static function start(array $settings): static
    {
        return StartFanMonitorService::run($settings);
    }
}
