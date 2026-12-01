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

class Windows extends BaseAdapter
{
    private ?bool $wmicAvailable = null;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $cimStats = null;

    /**
     * {@inheritDoc}
     */
    public function cpuCores(): int
    {
        if (! $this->hasWmic()) {
            return (int) ($this->getCimStats()['cpu_cores'] ?? 0);
        }

        $cpu = (string) shell_exec('wmic cpu get NumberOfCores');

        return (int) trim(str_ireplace('NumberOfCores', '', $cpu));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuFree()
    {
        if (! $this->hasWmic()) {
            return (int) ($this->getCimStats()['cpu_load'] ?? 0);
        }

        $cpu = (string) shell_exec('wmic cpu get LoadPercentage');

        return (int) trim(str_ireplace('LoadPercentage', '', $cpu));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuFrequency(bool $format = true)
    {
        $cpu = $this->cpuName();

        $parts = explode('@', $cpu);
        if (isset($parts[1])) {
            return trim($parts[1]);
        }

        return $this->cpuSpeed($format);
    }

    /**
     * {@inheritDoc}
     */
    public function cpuName(): string
    {
        if (! $this->hasWmic()) {
            return trim((string) ($this->getCimStats()['cpu_name'] ?? ''));
        }

        $cpu = (string) shell_exec('wmic cpu get Name');

        return trim(str_ireplace('Name', '', $cpu));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuProcessors(): int
    {
        if (! $this->hasWmic()) {
            return (int) ($this->getCimStats()['cpu_processors'] ?? 0);
        }

        $cpu = (string) shell_exec('wmic cpu get NumberOfLogicalProcessors');

        return (int) trim(str_ireplace('NumberOfLogicalProcessors', '', $cpu));
    }

    /**
     * {@inheritDoc}
     */
    public function cpuSpeed(bool $format = true)
    {
        if (! $this->hasWmic()) {
            $mhz = (int) ($this->getCimStats()['cpu_speed_mhz'] ?? 0);
        } else {
            $cpu = (string) shell_exec('wmic cpu get CurrentClockSpeed');
            $mhz = (int) trim(str_ireplace('CurrentClockSpeed', '', $cpu));
        }

        $hz = 1000000 * $mhz;

        return $format ? $this->hz2size($hz) : $hz;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuVendor(): string
    {
        if (! $this->hasWmic()) {
            return trim((string) ($this->getCimStats()['cpu_vendor'] ?? ''));
        }

        $cpu = (string) shell_exec('wmic cpu get Manufacturer');

        return trim(str_ireplace('Manufacturer', '', $cpu));
    }

    /**
     * {@inheritDoc}
     */
    public function diskPartitions(): array
    {
        $drives = shell_exec('fsutil fsinfo drives');

        if (! is_string($drives)) {
            return [];
        }

        $drives = preg_replace('/^[^:]+:\s*/', '', trim($drives));
        $list   = preg_split('/\s+/', (string) $drives) ?: [];

        $partitions = array_filter($list, static fn ($drive) => $drive !== '' && is_dir($drive));

        return array_values($partitions);
    }

    public function macAddress(): ?string
    {
        // this windows version works on xp running apache
        // based server. it has not been tested with anything
        // else, however it should work with NT, and 2000 also
        // execute the ipconfig
        @exec('ipconfig/all', $lines);
        // count number of lines, if none returned return MAC_404
        // thanks go to Gert-Rainer Bitterlich <bitterlich -at- ima-dresden -dot- de>
        if (count($lines) === 0) {
            return null;
        }
        // $path the lines together
        $conf = implode(PHP_EOL, $lines);

        $lines = explode(PHP_EOL, $conf);

        foreach ($lines as $key => $line) {
            // check for the mac signature in the line
            // originally the check was checking for the existence of string 'physical address'
            // however Gert-Rainer Bitterlich pointed out this was for english language
            // based servers only. preg_match updated by Gert-Rainer Bitterlich. Thanks
            if (preg_match('/([0-9a-f][0-9a-f][-:]){5}([0-9a-f][0-9a-f])/i', $line)) {
                $trimmedLine = trim($line);
                // take of the mac addres and return
                return trim(substr($trimmedLine, strrpos($trimmedLine, ' ')));
            }
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    public function osRelease(): string
    {
        $wmic = explode(PHP_EOL, shell_exec('wmic OS get Caption'));

        return trim($wmic[1] ?? '');
    }

    /**
     * {@inheritDoc}
     */
    public function ramFree(bool $format = true)
    {
        if (! $this->hasWmic()) {
            $kb = (int) ($this->getCimStats()['ram_free_kb'] ?? 0);
        } else {
            $ram = (string) shell_exec('wmic OS get FreePhysicalMemory /Value');
            $kb  = (int) trim(str_ireplace('FreePhysicalMemory=', '', $ram));
        }

        $bytes = 1024 * $kb;

        return $format ? $this->byte2size($bytes) : $bytes;
    }

    /**
     * {@inheritDoc}
     */
    public function ramList(bool $format = true): array
    {
        if (! $this->hasWmic()) {
            $list = (array) ($this->getCimStats()['ram_modules'] ?? []);
            if ($list === [] && ($totalKb = (int) ($this->getCimStats()['ram_total_kb'] ?? 0)) > 0) {
                $list = [1024 * $totalKb];
            }

            return array_map(fn ($v) => $format ? $this->byte2size((int) $v) : (int) $v, $list);
        }

        $ram = shell_exec('wmic memorychip get capacity');

        if (! is_string($ram)) {
            return [];
        }

        $ram  = trim(str_ireplace('Capacity', '', $ram));
        $list = array_filter(preg_split('/\s+/', $ram) ?: [], static fn ($v) => is_numeric($v) && (int) $v > 0);

        return array_values(array_map(fn ($v) => $format ? $this->byte2size((int) $v) : (int) $v, $list));
    }

    /**
     * {@inheritDoc}
     */
    public function ramUsedPercentage(bool $format = true)
    {
        $total      = $this->ramTotal(false);
        $percentage = $total > 0 ? (100 - ($this->ramFree(false) / $total * 100)) : 0;

        return $format ? number_format($percentage, 0, '.', '') . '%' : $percentage;
    }

    private function hasWmic(): bool
    {
        if ($this->wmicAvailable !== null) {
            return $this->wmicAvailable;
        }

        $where               = (string) shell_exec('where wmic 2>NUL');
        $this->wmicAvailable = trim($where) !== '';

        return $this->wmicAvailable;
    }

    /**
     * Fallback PowerShell CIM for Windows 11 (24H2+) where `wmic` has been removed.
     *
     * @return array<string, mixed>
     */
    private function getCimStats(): array
    {
        if ($this->cimStats !== null) {
            return $this->cimStats;
        }

        $ps = 'powershell -NoProfile -NonInteractive -Command "'
            . '$os = Get-CimInstance Win32_OperatingSystem;'
            . '$cpu = Get-CimInstance Win32_Processor | Select-Object -First 1;'
            . '$mem = @(Get-CimInstance Win32_PhysicalMemory | ForEach-Object { [int64]$_.Capacity });'
            . '@{'
            . 'cpu_name=$cpu.Name;cpu_cores=$cpu.NumberOfCores;cpu_processors=$cpu.NumberOfLogicalProcessors;'
            . 'cpu_speed_mhz=$cpu.CurrentClockSpeed;cpu_vendor=$cpu.Manufacturer;cpu_load=$cpu.LoadPercentage;'
            . 'ram_free_kb=$os.FreePhysicalMemory;ram_total_kb=$os.TotalVisibleMemorySize;ram_modules=$mem'
            . '} | ConvertTo-Json -Compress"';

        $json    = shell_exec($ps);
        $decoded = is_string($json) && trim($json) !== '' ? json_decode(trim($json), true) : null;

        return $this->cimStats = is_array($decoded) ? $decoded : [];
    }
}
