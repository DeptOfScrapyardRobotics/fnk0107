# dept-of-scrapyard-robotics/fnk0107

Laravel package for monitoring and controlling FNK0107 case hardware on Raspberry Pi 5 systems.

It provides:

- a daemon loop that samples system and fan state,
- daemon-managed Octane and Reverb child processes,
- JSON API endpoints for CPU/GPU/RAM/HDD stats,
- broadcast events for real-time UI updates,
- CSV logging for historical stats.

## Installation

```bash
composer require dept-of-scrapyard-robotics/fnk0107
```

The package is auto-discovered by Laravel.

## Publish config

```bash
php artisan vendor:publish --tag=fnk0107
```

This publishes `config/fnk0107.php`.

## Runtime model

The daemon is the primary runtime. It boots and supervises web services.

1. Start daemon command (`fnk0107:go` or `fnk0107:go2`)
2. Daemon boots Reverb + Octane
3. Daemon executes monitoring services each tick
4. Services log changes and dispatch broadcast events
5. Daemon restarts failed web service processes

The daemon tick speed is configured with `fnk0107.daemon_hz` (default `120`).

## Artisan commands

- `fnk0107:go` - start daemon loop with in-process web service supervision.
- `fnk0107:go2` - start daemon loop with web services handled in a parallel runtime.
- `fnk0107:service:register` - register a systemd unit for daemon startup at boot.
- `fnk0107:service:restart` - restart a registered systemd service.
- `fnk0107:service:unregister` - stop/disable/remove the systemd unit.

### systemd quickstart

```bash
sudo php artisan fnk0107:service:register --start
```

By default, the generated unit launches `fnk0107:go2`.

## Configuration

Default config (`config/fnk0107.php`):

```php
use DeptOfScrapyardRobotics\FNK0107\Services\Daemon\SystemMonitorService;

return [
    'octane' => false,
    'reverb' => false,
    'api_middleware' => [],
    'daemon_hz' => 120,
    'services' => [
        'system_monitor' => [
            'class' => SystemMonitorService::class,
            'settings' => [
                'logs' => [
                    'cpu' => storage_path('cpu_log.csv'),
                    'gpu' => storage_path('gpu_log.csv'),
                    'hdd' => storage_path('hdd_log.csv'),
                    'ram' => storage_path('ram_log.csv'),
                ],
            ],
        ],
    ],
];
```

## API routes

The package currently registers API routes under the legacy prefix:

- `/api/pironman5/system/stats/cpu/*`
- `/api/pironman5/system/stats/gpu/*`
- `/api/pironman5/system/stats/ram/*`
- `/api/pironman5/system/stats/hdd/*`

Endpoints:

- `GET /api/pironman5/system/stats/cpu/load`
- `GET /api/pironman5/system/stats/cpu/temp`
- `GET /api/pironman5/system/stats/cpu/log`
- `GET /api/pironman5/system/stats/gpu/load`
- `GET /api/pironman5/system/stats/gpu/log`
- `GET /api/pironman5/system/stats/ram/info`
- `GET /api/pironman5/system/stats/ram/log`
- `GET /api/pironman5/system/stats/hdd/disks`
- `GET /api/pironman5/system/stats/hdd/log`

## Broadcast events

- `CPUStatsChanged` on channel `system-stats`
- `RAMStatsChanged` on channel `system-stats`
- `HDDStatsChanged` on channel `system-stats`
- `FanStatsChanged` on channel `fan-stats`

## Core package structure

- `src/CaseFans/*` - fan and LED control abstractions.
- `src/Services/Daemon/*` - daemon services and web process manager.
- `src/Console/Commands/*` - daemon and service management commands.
- `src/Actions/SystemStats/*` - stat collection actions.
- `src/Http/Controllers/API/*` - API controllers.
- `src/Events/*` - broadcast event payloads.
- `src/DTO/*` - typed system stat data objects.

## Notes

- Octane and Reverb are started by the daemon, not as standalone required entrypoints.
- CSV logs are written only when monitored values change.
- `ext-fd` and `ext-gpio` are required for low-level hardware interaction.

## License

MIT
