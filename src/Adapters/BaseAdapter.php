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

abstract class BaseAdapter
{
    /**
     * Count number of cpu cores
     */
    abstract public function cpuCores(): int;

    /**
     * Retrieve CPU usage as a percentage.
     *
     * @return float|int CPU usage between 0 and 100.
     */
    abstract public function cpuFree();

    /**
     * Retrieve a real frequency of processor
     *
     * @return int|string if $format set to true, return a string like `'2GHz'` otherwise, return a raw value in Hz like `2000000`
     */
    abstract public function cpuFrequency(bool $format = true);

    /**
     * Retrieve cpu name
     */
    abstract public function cpuName(): string;

    /**
     * Count number of logical processors
     */
    abstract public function cpuProcessors(): int;

    /**
     * Retrieves the current rotation speed of the processor
     *
     * @return int|string if $format set to true, return a string like `'2GHz'` otherwise, return a raw value in Hz like `2000000`
     */
    abstract public function cpuSpeed(bool $format = true);

    /**
     * Get cpu manufacturer
     */
    abstract public function cpuVendor(): string;

    /**
     * Collect all the partitions of the hard drive
     */
    abstract public function diskPartitions(): array;

    /**
     * Get Mac Address
     */
    abstract public function macAddress(): ?string;

    /**
     * Get OS Release
     */
    abstract public function osRelease(): string;

    /**
     * Retrieve the free ram resources.
     *
     * @return int|string if $format set to true, return a string like `'2GB'` otherwise, return a raw value in bytes like `2000000`
     */
    abstract public function ramFree(bool $format = true);

    /**
     * List the different memory bars
     *
     * @return list<int|string> if $format set to true, return an array of strings like `['2 GB', '4 GB']` otherwise, return an array of raw values in bytes like `[2000000, 40000]`
     */
    abstract public function ramList(bool $format = true): array;

    /**
     * Get the cpu architecture and bits
     */
    public function cpuArchitecture(): string
    {
        return php_uname('m');
    }

    /**
     * Recovering the total storage capacity of the hard drive
     *
     * @return int|string if $format set to true, return a string like `'2GB'` otherwise, return a raw value in bytes like `2000000`
     */
    public function diskCapacity(bool $format = true)
    {
        $capacity = array_sum($this->diskPartitionsSpaces(false));

        return $format ? $this->byte2size($capacity) : $capacity;
    }

    /**
     * Counts the number of hard disk partitions
     */
    public function diskCountPartitions(): int
    {
        return count($this->diskPartitions());
    }

    /**
     * Retrieves the free storage space of a given partition of the hard drive
     *
     * @return int|string if $format set to true, return a string like `'2GB'` otherwise, return a raw value in bytes like `2000000`
     */
    public function diskFree(bool $format = true, string $partition = '/')
    {
        $usage = (int) disk_free_space($partition);

        return $format ? $this->byte2size($usage) : $usage;
    }

    /**
     * Retrieve the free resources from the total resources as a percentage.
     *
     * @return int|string if $format set to true, return a string like `'2%'` otherwise, return a raw value in bytes like `2`
     */
    public function diskFreePercentage(bool $format = true, string $partition = '/')
    {
        $total = $this->diskTotal(false, $partition);
        $free  = $this->diskFree(false, $partition);

        $percentage = $total > 0 ? $free / $total * 100 : 0;

        return $format ? number_format($percentage, 0, '.', '') . '%' : $percentage;
    }

    /**
     * Determine the storage capacity of each partition on the hard drive
     *
     * @return list<int|string> if $format set to true, return an array of string like `['2GB', '4GB']` otherwise, return an array of raw value in bytes like `[2000000, 40000]`
     */
    public function diskPartitionsSpaces(bool $format = true, bool $onlytotalspace = true): array
    {
        $partitions = $this->diskPartitions();

        foreach ($partitions as $key => $value) {
            if ($onlytotalspace) {
                $partitions[$value] = $this->diskTotal($format, $value);
            } else {
                $partitions[$value] = [
                    'free'           => $this->diskFree($format, $value),
                    'freePercentage' => $this->diskFreePercentage($format, $value),
                    'total'          => $this->diskTotal($format, $value),
                    'used'           => $this->diskUsed($format, $value),
                    'usedPercentage' => $this->diskUsedPercentage($format, $value),
                ];
            }
            unset($partitions[$key]);
        }

        return $partitions;
    }

    /**
     * Recovering the total storage capacity of a given partition of the hard drive
     *
     * @return int|string if $format set to true, return a string like `'2GB'` otherwise, return a raw value in bytes like `2000000`
     */
    public function diskTotal(bool $format = true, string $partition = '/')
    {
        $usage = (int) disk_total_space($partition);

        return $format ? $this->byte2size($usage) : $usage;
    }

    /**
     * Retrieve the used disk space.
     *
     * @return int|string if $format set to true, return a string like `'2 GB'` otherwise, return a raw value in bytes like `2000000`
     */
    public function diskUsed(bool $format = true, string $partition = '/')
    {
        $usage = max(0, $this->diskTotal(false, $partition) - $this->diskFree(false, $partition));

        return $format ? $this->byte2size($usage) : $usage;
    }

    /**
     * Retrieve the used disk space as a percentage.
     *
     * @return float|string if $format set to true, return a string like `'45%'` otherwise, return a numeric percentage
     */
    public function diskUsedPercentage(bool $format = true, string $partition = '/')
    {
        $total = $this->diskTotal(false, $partition);
        $free  = $this->diskFree(false, $partition);

        $percentage = $total > 0 ? (($total - $free) / $total * 100) : 0;

        return $format ? number_format($percentage, 0, '.', '') . '%' : $percentage;
    }

    /**
     * Finds out max PHP execution time limit from php.ini
     *
     * @return int in seconds. If set to zero, no time limit is imposed.
     */
    public function executionTimeLimit(): int
    {
        return (int) ini_get('max_execution_time');
    }

    /**
     * Get the OS hostname
     */
    public function hostname(): string
    {
        return php_uname('n');
    }

    /**
     * Get the specified position IP address
     */
    public function ipAddress(int $position = 0): string
    {
        $ips = $this->ipsAddress();

        if (isset($ips[$position])) {
            return $ips[$position];
        }

        return $ips[0] ?? '127.0.0.1';
    }

    /**
     * Get all the IPs address
     *
     * @return list<string>
     */
    public function ipsAddress(): array
    {
        $ips = [];

        $ip = $_SERVER['SERVER_ADDR'] ?? '';
        if (empty($ip) || $ip === '::1') {
            $ip = gethostname();
            if ($ip) {
                $ip = gethostbyname($ip);
            } else {
                $ip = $_SESSION['HTTP_HOST'] ?? '127.0.0.1';
            }
        }
        $ips[] = $ip;

        if (! empty($_SERVER['SERVER_ADDR'])) {
            $addr = gethostbyaddr($_SERVER['SERVER_ADDR']);
            if ($addr) {
                $ips[] = gethostbyname($addr);
            }
        }

        if (! empty($_SERVER['SERVER_NAME'])) {
            $ips[] = gethostbyname($_SERVER['SERVER_NAME']);
        }

        return array_unique(array_filter($ips, static fn ($ip) => ! empty($ip)));
    }

    /**
     * Get the OS kernel
     */
    public function kernel(): string
    {
        return php_uname('r');
    }

    /**
     * Finds out PHP memory limit from php.ini
     *
     * @return int|string if $format set to true, return a string like `'2 MB'` (or `'Unlimited'`) otherwise, return a raw value in bytes (or `-1` if unlimited)
     */
    public function memoryLimit(bool $format = true)
    {
        $raw = trim((string) ini_get('memory_limit'));
        if ($raw === '-1') {
            return $format ? 'Unlimited' : -1;
        }

        $usage = $this->getBytesFromPhpIniValue($raw);

        return $format ? $this->byte2size($usage) : $usage;
    }

    /**
     * Returns the amount of memory allocated to PHP
     *
     * @return int|string if $format set to true, return a string like `'2MB'` otherwise, return a raw value in bytes like `2000`
     */
    public function memoryUsage(bool $format = true)
    {
        if ($this->requiredFunction('memory_get_usage')) {
            $usage = memory_get_usage();

            return $format ? $this->byte2size($usage) : $usage;
        }

        return 0;
    }

    /**
     * Get the Os
     */
    public function os(): string
    {
        $parts = explode('\\', static::class);

        return array_pop($parts);
    }

    /**
     * Count the number of memory bars available
     */
    public function ramCount(): int
    {
        return count($this->ramList());
    }

    /**
     * Retrieve the free rate (as percentage) of the RAM.
     *
     * @return int|string if $format set to true, return a string like `'2%'` otherwise, return a raw value in bytes like `2`
     */
    public function ramFreePercentage(bool $format = true)
    {
        $total      = $this->ramTotal(false);
        $percentage = $total > 0 ? $this->ramFree(false) / $total * 100 : 0;

        return $format ? number_format($percentage, 0, '.', '') . '%' : $percentage;
    }

    /**
     * Retrieve the total ram resources.
     *
     * @return int|string if $format set to true, return a string like `'2GB'` otherwise, return a raw value in bytes like `2000000`
     */
    public function ramTotal(bool $format = true)
    {
        $ram = array_sum($this->ramList(false));

        return $format ? $this->byte2size($ram) : $ram;
    }

    /**
     * Get the consumption rate of the RAM
     *
     * @return int|string if $format set to true, return a string like `'2GB'` otherwise, return a raw value in bytes like `2000000`
     */
    public function ramUsed(bool $format = true)
    {
        $usage = $this->ramTotal(false) - $this->ramFree(false);

        return $format ? $this->byte2size($usage) : $usage;
    }

    /**
     * Get the consumption rate (as a percentage) of the RAM
     *
     * @return float|string if $format set to true, return a string like `'65%'` otherwise, return a numeric percentage
     */
    public function ramUsedPercentage(bool $format = true)
    {
        $total      = $this->ramTotal(false);
        $percentage = $total > 0 ? (100 - ($this->ramFree(false) / $total * 100)) : 0;

        return $format ? number_format($percentage, 0, '.', '') . '%' : $percentage;
    }

    /**
     * Throws an exception if the function does not exist or is disabled
     *
     * @param string $name of the required functions
     */
    protected function requiredFunction(string ...$name)
    {
        $present  = true;
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        foreach ($name as $item) {
            if (! function_exists($item)) {
                $present = false;
                // throw new \BadFunctionCallException('Function '.$item.' does not exist.');
                break;
            }
            if (in_array($item, $disabled, true)) {
                $present = false;
                // throw new \BadFunctionCallException('Function '.$name.' is disabled in php.ini.');
                break;
            }
        }

        return $present;
    }

    /**
     * Execute a platform command.
     */
    protected function executeCommand(string $command): ?string
    {
        return shell_exec($command);
    }

    /**
     * Read a system file when it is available.
     */
    protected function readSystemFile(string $file): ?string
    {
        $content = @file_get_contents($file);

        return $content === false ? null : $content;
    }

    /**
     * Pause between system counter samples.
     */
    protected function pause(int $microseconds): void
    {
        usleep($microseconds);
    }

    /**
     * Gives the weight in B, KB, MB depending on the number of bytes passed in the parameter
     */
    protected function byte2size(int $bytes, int $format = 1024, int $precision = 2): string
    {
        return $this->toSize($bytes, ['B', 'KB', 'MB', 'GB', 'TB'], $format, $precision);
    }

    /**
     * Gives the frequency in Hz, KHz, MHz, GHz, THz depending on the number of Hz passed in the parameter
     */
    protected function hz2size(int $hz, int $format = 1000, int $precision = 2): string
    {
        return $this->toSize($hz, ['Hz', 'KHz', 'MHz', 'GHz', 'THz'], $format, $precision);
    }

    private function toSize(int $size, array $unit, int $format, int $precision = 2): string
    {
        if ($size <= 0) {
            return '0 ' . $unit[0];
        }

        $i = min((int) floor(log($size, $format)), count($unit) - 1);

        return round($size / ($format ** $i), $precision) . ' ' . $unit[$i];
    }

    /**
     * Converts shorthand memory notation value to bytes
     *
     * @param string $val Memory size shorthand notation string
     *
     * @return int in bytes
     */
    protected function getBytesFromPhpIniValue($val)
    {
        $val = trim((string) $val);
        if ($val === '' || $val === '-1') {
            return 0;
        }

        $last = strtolower($val[strlen($val) - 1]);
        if (in_array($last, ['g', 'm', 'k'], true)) {
            $bytes = (int) substr($val, 0, -1);

            switch ($last) {
                case 'g':
                    $bytes *= 1024;

                    // no break;
                case 'm':
                    $bytes *= 1024;

                    // no break;
                case 'k':
                    $bytes *= 1024;
            }

            return $bytes;
        }

        return (int) $val;
    }
}
