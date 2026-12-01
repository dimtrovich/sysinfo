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

class Mac extends BaseAdapter
{
    use LinuxMac;

    /**
     * {@inheritDoc}
     */
    public function cpuCores(): int
    {
        return (int) trim((string) $this->executeCommand('sysctl -n hw.physicalcpu 2>/dev/null'));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuFree()
    {
        $output = (string) $this->executeCommand("top -l 2 -n 0 | grep 'CPU usage' | tail -1");
        if (! preg_match('/([\d.]+)%\s*user,\s*([\d.]+)%\s*sys/i', $output, $matches)) {
            return 0;
        }

        return round((float) $matches[1] + (float) $matches[2], 2);
    }

    /**
     * {@inheritDoc}
     */
    public function cpuFrequency(bool $format = true)
    {
        $frequency = $this->sysctlFrequency('hw.cpufrequency');
        if ($frequency <= 0) {
            $frequency = $this->sysctlFrequency('hw.cpufrequency_max');
        }

        return $format ? $this->hz2size($frequency) : $frequency;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuName(): string
    {
        return trim((string) $this->executeCommand('sysctl -n machdep.cpu.brand_string 2>/dev/null'));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuProcessors(): int
    {
        return (int) trim((string) $this->executeCommand('sysctl -n hw.logicalcpu 2>/dev/null'));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuSpeed(bool $format = true)
    {
        $frequency = $this->sysctlFrequency('hw.cpufrequency');
        if ($frequency <= 0) {
            $frequency = $this->sysctlFrequency('hw.cpufrequency_max');
        }

        return $format ? $this->hz2size($frequency) : $frequency;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuVendor(): string
    {
        $vendor = trim((string) $this->executeCommand('sysctl -n machdep.cpu.vendor 2>/dev/null'));
        if ($vendor !== '') {
            return $vendor;
        }

        $name = $this->cpuName();
        if (str_contains(strtolower($name), strtolower('Apple'))) {
            return 'Apple';
        }
        if (str_contains(strtolower($name), strtolower('AMD'))) {
            return 'AMD';
        }
        if (str_contains(strtolower($name), strtolower('Intel'))) {
            return 'Intel';
        }

        return '';
    }

    /**
     * {@inheritDoc}
     */
    public function diskPartitions(): array
    {
        $output = $this->executeCommand('df -Pk');
        if ($output === null || trim($output) === '') {
            return [];
        }

        $partitions = [];

        foreach (array_slice(preg_split('/\r?\n/', trim($output)) ?: [], 1) as $line) {
            $fields = preg_split('/\s+/', trim($line)) ?: [];
            if (count($fields) < 6) {
                continue;
            }

            $mount              = str_replace('\\040', ' ', end($fields));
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
        return trim((string) $this->executeCommand('uname -rs'));
    }

    /**
     * {@inheritDoc}
     */
    public function ramFree(bool $format = true)
    {
        $stats = (string) $this->executeCommand('vm_stat');
        $pages = 0;

        foreach (['free', 'inactive', 'speculative', 'purgeable'] as $name) {
            if (preg_match('/^Pages ' . $name . ':\s*(\d+)/mi', $stats, $matches)) {
                $pages += (int) $matches[1];
            }
        }

        $pageSize = 4096;
        if (preg_match('/page size of\s+(\d+)\s+bytes/i', $stats, $matches)) {
            $pageSize = (int) $matches[1];
        }
        $bytes = $pages * $pageSize;

        return $format ? $this->byte2size($bytes) : $bytes;
    }

    /**
     * {@inheritDoc}
     */
    public function ramList(bool $format = true): array
    {
        $total = $this->ramTotal(false);
        if ($total <= 0) {
            return [];
        }

        return [$format ? $this->byte2size($total) : $total];
    }

    /**
     * {@inheritDoc}
     */
    public function ramTotal(bool $format = true)
    {
        $total = (int) trim((string) $this->executeCommand('sysctl -n hw.memsize 2>/dev/null'));

        if ($total <= 0) {
            $hostInfo = (string) $this->executeCommand("hostinfo | grep 'Primary memory available:'");
            if (preg_match('/Primary memory available:\s*([\d.]+)\s*(gigabytes|megabytes)/i', $hostInfo, $matches)) {
                $total = (int) round((float) $matches[1] * (str_starts_with(strtolower($matches[2]), strtolower('giga')) ? 1024 ** 3 : 1024 ** 2));
            }
        }

        return $format ? $this->byte2size($total) : $total;
    }

    private function sysctlFrequency(string $key): int
    {
        $value = trim((string) $this->executeCommand('sysctl -n ' . $key . ' 2>/dev/null'));

        return is_numeric($value) ? (int) $value : 0;
    }
}
