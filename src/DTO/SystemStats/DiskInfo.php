<?php

namespace DeptOfScrapyardRobotics\FNK0107\DTO\SystemStats;

class DiskInfo extends SystemStats
{
    public function __construct(
        /** Resolved block device path, e.g. /dev/nvme0n1p2. */
        public readonly string $device,
        /** Filesystem mount point, or null when not mounted. */
        public readonly ?string $mount_point,
        /** Filesystem type (ext4, vfat, …), or null when not mounted. */
        public readonly ?string $fs_type,
        /** Hardware class: nvme | sdcard | usb | unknown. */
        public readonly string $type,
        /** Whether the partition is currently mounted. */
        public readonly bool $mounted,
        public readonly int $total_bytes,
        public readonly ?int $used_bytes,
        public readonly ?int $free_bytes,
        public readonly float $total_gb,
        public readonly ?float $used_gb,
        public readonly ?float $free_gb,
        /** 0–100, or null when not mounted. */
        public readonly ?float $percent_used,
    ) {}
}
