<?php

namespace DeptOfScrapyardRobotics\FNK0107\Providers;

use DeptOfScrapyardRobotics\FNK0107\Console\Commands\RegisterDaemonCommand;
use DeptOfScrapyardRobotics\FNK0107\Console\Commands\RestartDaemonCommand;
use DeptOfScrapyardRobotics\FNK0107\Console\Commands\StartDaemonCommand;
use DeptOfScrapyardRobotics\FNK0107\Console\Commands\StartParallelDaemonCommand;
use DeptOfScrapyardRobotics\FNK0107\Console\Commands\UnregisterDaemonCommand;
use ProjectSaturnStudios\LaravelDesignPatterns\Providers\BaseServiceProvider;

class FNK0107ServiceProvider extends BaseServiceProvider
{
    protected array $config = [
        'fnk0107' => __DIR__.'/../../config/fnk0107.php',
    ];

    protected array $publishable_config = [
        ['key' => 'fnk0107', 'file_path' => 'fnk0107.php', 'groups' => ['fnk0107']],
    ];

    protected array $routes = [
        __DIR__.'/../../routes/api.php',
    ];

    protected array $commands = [
        StartDaemonCommand::class,
        StartParallelDaemonCommand::class,
        RegisterDaemonCommand::class,
        RestartDaemonCommand::class,
        UnregisterDaemonCommand::class,
    ];

    protected array $bootables = [];

    protected array $migrations = [

    ];

    protected function mainBooted(): void
    {
        $this->publishMigrations();
    }

    public function publishMigrations(): void
    {
        foreach ($this->migrations as $module_table_name) {
            $modules = collect(scandir(base_path('database/migrations')))->filter(function ($item) use ($module_table_name) {
                return str_contains($item, "create_{$module_table_name}_table");
            })->toArray();

            if (empty($modules)) {
                $timestamp = date('Y_m_d_His', time());
                $stub = __DIR__."/../../database/migrations/create_{$module_table_name}_table.php";
                $target = $this->app->databasePath().'/migrations/'.$timestamp."_create_{$module_table_name}_table.php";

                $this->publishes([$stub => $target], 'fnk0107.migrations.all');
                $this->publishes([$stub => $target], "fnk0107.migrations.{$module_table_name}");
            }
        }
    }
}
