<?php

namespace DeptOfScrapyardRobotics\FNK0107\Actions\SystemStats\HDD;

use DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats\DiskInfo;
use Lorisleiva\Actions\Concerns\AsAction;

class GetMountedDiskInfo
{
    use AsAction;

    private const SKIP_FS_TYPES = [
        'proc', 'sysfs', 'devtmpfs', 'devpts', 'tmpfs', 'cgroup', 'cgroup2',
        'pstore', 'bpf', 'tracefs', 'debugfs', 'securityfs', 'fusectl',
        'hugetlbfs', 'mqueue', 'configfs', 'ramfs', 'autofs', 'squashfs',
        'overlay', 'nsfs', 'rpc_pipefs',
    ];

    /** Block device name patterns relevant to the Pironman 5 hardware. */
    private const DEVICE_PATTERN = '/^(nvme\d+n\d+|mmcblk\d+|sd[a-z]+)$/';

    /** @return DiskInfo[] */
    public function handle(): array
    {
        $mounts = $this->parseMounts();
        $disks  = [];
        $seen   = [];

        // Walk /sys/block to discover ALL physical devices, mounted or not.
        foreach (@scandir('/sys/block') ?: [] as $name) {
            if (!preg_match(self::DEVICE_PATTERN, $name)) {
                continue;
            }

            $sys_dev_path = "/sys/block/{$name}";
            $type         = $this->classifyDevice($name);

            // Collect partition sub-entries (e.g. nvme0n1p1, mmcblk0p2, sda1).
            $partition_names = array_values(array_filter(
                @scandir($sys_dev_path) ?: [],
                fn($e) => preg_match('/^' . preg_quote($name, '/') . 'p?\d+$/', $e),
            ));

            // If no partition table, treat the whole device as the target.
            $targets = $partition_names ?: [$name];

            foreach ($targets as $target_name) {
                $dev_path = "/dev/{$target_name}";
                $sys_path = $partition_names
                    ? "{$sys_dev_path}/{$target_name}"
                    : $sys_dev_path;

                if (isset($seen[$dev_path])) {
                    continue;
                }
                $seen[$dev_path] = true;

                if (isset($mounts[$dev_path])) {
                    $disks[] = $mounts[$dev_path];
                } else {
                    $disks[] = $this->buildUnmountedEntry($dev_path, $type, $sys_path);
                }
            }
        }

        return $disks;
    }

    /** @return DiskInfo[] keyed by real device path */
    private function parseMounts(): array
    {
        $mounts = [];

        foreach (@file('/proc/mounts', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $parts = preg_split('/\s+/', $line);
            if (count($parts) < 4) {
                continue;
            }

            [$device, $mount_point, $fs_type] = $parts;

            if (in_array($fs_type, self::SKIP_FS_TYPES, true)) {
                continue;
            }

            if (!str_starts_with($device, '/dev/')) {
                continue;
            }

            $real_device = realpath($device) ?: $device;

            if (isset($mounts[$real_device])) {
                continue;
            }

            $total_bytes  = @disk_total_space($mount_point) ?: 0;
            $free_bytes   = @disk_free_space($mount_point)  ?: 0;
            $used_bytes   = max(0, $total_bytes - $free_bytes);
            $total_gb     = 0.0;
            $used_gb      = 0.0;
            $free_gb      = 0.0;
            $percent_used = 0.0;

            if ($total_bytes > 0) {
                $total_gb     = round($total_bytes / (1024 ** 3), 2);
                $used_gb      = round($used_bytes  / (1024 ** 3), 2);
                $free_gb      = round($free_bytes   / (1024 ** 3), 2);
                $percent_used = round(($used_bytes / $total_bytes) * 100, 2);
            }

            $mounts[$real_device] = new DiskInfo(
                device:       $real_device,
                mount_point:  $mount_point,
                fs_type:      $fs_type,
                type:         $this->classifyDevice($real_device),
                mounted:      true,
                total_bytes:  $total_bytes,
                used_bytes:   $used_bytes,
                free_bytes:   $free_bytes,
                total_gb:     $total_gb,
                used_gb:      $used_gb,
                free_gb:      $free_gb,
                percent_used: $percent_used,
            );
        }

        return $mounts;
    }

    /**
     * Build a DiskInfo for a device that is present but not mounted.
     * Size is read directly from the kernel's sysfs block size file
     * (always expressed in 512-byte logical sectors on Linux).
     */
    private function buildUnmountedEntry(string $dev_path, string $type, string $sys_path): DiskInfo
    {
        $sectors    = (int) trim(@file_get_contents("{$sys_path}/size") ?: '0');
        $size_bytes = $sectors * 512;

        return new DiskInfo(
            device:       $dev_path,
            mount_point:  null,
            fs_type:      null,
            type:         $type,
            mounted:      false,
            total_bytes:  $size_bytes,
            used_bytes:   null,
            free_bytes:   null,
            total_gb:     $size_bytes > 0 ? round($size_bytes / (1024 ** 3), 2) : 0.0,
            used_gb:      null,
            free_gb:      null,
            percent_used: null,
        );
    }

    private function classifyDevice(string $device): string
    {
        $base = basename($device);

        if (str_contains($base, 'nvme'))       return 'nvme';
        if (str_contains($base, 'mmcblk'))     return 'sdcard';
        if (preg_match('/^sd[a-z]/', $base))   return 'usb';

        return 'unknown';
    }
}
