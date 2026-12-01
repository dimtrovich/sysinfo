<?php

/**
 * This file is part of dimtrovich/sysinfo (PHP System Informations).
 *
 * (c) 2022 Dimitri Sitchet Tomkeu <devcode.dst@gmail.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Dimtrovich\Sysinfo\Adapters;

use Dimtrovich\Sysinfo\Traits\LinuxMac;

class Linux extends BaseAdapter
{
    use LinuxMac;

    /**
     * Contains all the memory stats from 'free'.
     *
     * @var array<int, string>
     */
    private $ram_resources = [];

    public function __construct()
    {
        $free = trim((string) $this->executeCommand('free'));
        if ($free === '') {
            return;
        }

        $lines = preg_split('/\r?\n/', $free) ?: [];
        if (isset($lines[1])) {
            $memory              = preg_split('/\s+/', trim($lines[1])) ?: [];
            $this->ram_resources = $memory;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function cpuCores(): int
    {
        $cpuInfo = $this->cpuInfo();
        preg_match_all('/^processor\s*:/mi', $cpuInfo, $processors);

        preg_match_all('/^physical id\s*:\s*(\d+)\s*$.*?^core id\s*:\s*(\d+)\s*$/msi', $cpuInfo, $cores);
        $uniqueCores = [];

        foreach ($cores[1] as $index => $physicalId) {
            $uniqueCores[$physicalId . ':' . $cores[2][$index]] = true;
        }

        if ($uniqueCores !== []) {
            return count($uniqueCores);
        }

        return max(1, count($processors[0]));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuFree()
    {
        $first = $this->cpuTimes();
        if ($first === []) {
            return 0;
        }

        $this->pause(100000);
        $second = $this->cpuTimes();
        if ($second === []) {
            return 0;
        }

        $totalDelta = $second['total'] - $first['total'];
        $idleDelta  = $second['idle'] - $first['idle'];
        if ($totalDelta <= 0) {
            return 0;
        }

        return round(max(0, min(100, ($totalDelta - $idleDelta) / $totalDelta * 100)), 2);
    }

    /**
     * {@inheritDoc}
     */
    public function cpuFrequency(bool $format = true)
    {
        $cpuInfo = $this->cpuInfo();
        if (! preg_match('/^cpu MHz\s*:\s*([\d.]+)/mi', $cpuInfo, $matches)) {
            $mhz = $this->frequencyFromFile('/sys/devices/system/cpu/cpu0/cpufreq/cpuinfo_max_freq', 1000);
        } else {
            $mhz = (float) $matches[1];
        }

        $hz = (int) round($mhz * 1000000);

        return $format ? $this->hz2size($hz) : $hz;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuName(): string
    {
        $cpuInfo = $this->cpuInfo();
        if (preg_match('/^(?:model name|Hardware)\s*:\s*(.+)$/mi', $cpuInfo, $matches)) {
            return trim($matches[1]);
        }

        return '';
    }

    /**
     * {@inheritDoc}
     */
    public function cpuProcessors(): int
    {
        $cpuInfo = $this->cpuInfo();
        preg_match_all('/^processor\s*:/mi', $cpuInfo, $matches);

        if ($matches[0] !== []) {
            return count($matches[0]);
        }

        return max(0, (int) trim((string) $this->executeCommand('getconf _NPROCESSORS_ONLN 2>/dev/null')));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuSpeed(bool $format = true)
    {
        $frequency = $this->frequencyFromFile('/sys/devices/system/cpu/cpu0/cpufreq/scaling_cur_freq', 1000);
        if ($frequency <= 0) {
            return $this->cpuFrequency($format);
        }

        $hz = $frequency * 1000000;

        return $format ? $this->hz2size($hz) : $hz;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuVendor(): string
    {
        $cpuInfo = $this->cpuInfo();
        if (preg_match('/^(?:vendor_id|CPU implementer)\s*:\s*(.+)$/mi', $cpuInfo, $matches)) {
            return trim($matches[1]);
        }

        return '';
    }

    /**
     * {@inheritDoc}
     */
    public function diskPartitions(): array
    {
        $mounts = $this->readSystemFile('/proc/self/mounts');
        if ($mounts === null) {
            $mounts = $this->readSystemFile('/proc/mounts');
        }
        if ($mounts === null) {
            return [];
        }

        $excludedTypes = [
            'autofs', 'binfmt_misc', 'cgroup', 'cgroup2', 'configfs', 'debugfs', 'devpts',
            'devtmpfs', 'fusectl', 'hugetlbfs', 'mqueue', 'nsfs', 'overlay', 'proc',
            'pstore', 'rpc_pipefs', 'securityfs', 'sysfs', 'tmpfs',
        ];
        $partitions = [];

        foreach (preg_split('/\r?\n/', trim($mounts)) ?: [] as $line) {
            $fields = preg_split('/\s+/', trim($line)) ?: [];
            if (count($fields) < 3 || in_array($fields[2], $excludedTypes, true)) {
                continue;
            }

            $mount              = str_replace(['\\040', '\\011', '\\134'], [' ', "\t", '\\'], $fields[1]);
            $partitions[$mount] = $mount;
        }

        return array_values($partitions);
    }

    /**
     * {@inheritDoc}
     */
    public function ipsAddress(): array
    {
        $ips = array_merge(
            parent::ipsAddress(),
            $this->findIps('/sbin/ifconfig'),
        );

        return array_values(array_unique(array_filter($ips, static fn ($ip) => ! empty($ip))));
    }

    /**
     * {@inheritDoc}
     */
    public function macAddress(): ?string
    {
        return $this->findMacAddress('/sbin/ifconfig', 'ether');
    }

    /**
     * {@inheritDoc}
     */
    public function osRelease(): string
    {
        $contents = $this->readSystemFile('/etc/os-release');
        $release  = $contents === null ? false : parse_ini_string($contents);

        return is_array($release) ? (string) ($release['PRETTY_NAME'] ?? '') : '';
    }

    /**
     * {@inheritDoc}
     */
    public function ramFree(bool $format = true)
    {
        $kb  = (int) ($this->ram_resources[6] ?? $this->ram_resources[3] ?? 0);
        $ram = 1024 * $kb;

        return $format ? $this->byte2size($ram) : $ram;
    }

    /**
     * {@inheritDoc}
     */
    public function ramList(bool $format = true): array
    {
        $output = (string) $this->executeCommand('dmidecode -t memory 2>/dev/null');
        preg_match_all('/^\s*Size:\s*(\d+)\s*(MB|GB|TB)\s*$/mi', $output, $matches, PREG_SET_ORDER);

        $modules = [];

        foreach ($matches as $match) {
            $multiplier = ['MB' => 1024 ** 2, 'GB' => 1024 ** 3, 'TB' => 1024 ** 4][strtoupper($match[2])];
            $modules[]  = (int) $match[1] * $multiplier;
        }

        if ($modules === []) {
            $total = (int) ($this->ram_resources[1] ?? 0) * 1024;
            if ($total > 0) {
                $modules[] = $total;
            }
        }

        return array_map(fn ($bytes) => $format ? $this->byte2size($bytes) : $bytes, $modules);
    }

    /**
     * {@inheritDoc}
     */
    public function ramTotal(bool $format = true)
    {
        $ram = 1024 * (int) ($this->ram_resources[1] ?? 0);

        return $format ? $this->byte2size($ram) : $ram;
    }

    private function cpuInfo(): string
    {
        return (string) $this->readSystemFile('/proc/cpuinfo');
    }

    /**
     * @return array{total: int, idle: int}|array{}
     */
    private function cpuTimes(): array
    {
        $stat = $this->readSystemFile('/proc/stat');
        if ($stat === null || ! preg_match('/^cpu\s+([\d ]+)/m', $stat, $matches)) {
            return [];
        }

        $values = array_map('intval', preg_split('/\s+/', trim($matches[1])) ?: []);
        if (count($values) < 4) {
            return [];
        }

        return [
            'total' => array_sum($values),
            'idle'  => $values[3] + ($values[4] ?? 0),
        ];
    }

    private function frequencyFromFile(string $file, int $divisor): int
    {
        $frequency = trim((string) $this->readSystemFile($file));

        return is_numeric($frequency) ? (int) ((int) $frequency / $divisor) : 0;
    }
}
