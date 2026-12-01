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
     * @var array
     */
    private $ram_resources;

    /**
     * Retrieves all memory statistics from 'free' that we need.
     *
     * @return void
     */
    public function __construct()
    {
        $this->ram_resources = [];
        $free                = trim((string) shell_exec('free'));

        if ($free !== '') {
            $free_arr = explode("\n", $free);
            if (isset($free_arr[1])) {
                $mem                 = array_filter(explode(' ', $free_arr[1]), static fn ($v) => $v !== '');
                $this->ram_resources = array_values($mem);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    public function cpuCores(): int
    {
        if (! is_file('/proc/cpuinfo')) {
            return 1;
        }

        $cpu = file_get_contents('/proc/cpuinfo');

        preg_match_all('/^processor/m', $cpu, $matches);

        return count($matches[0]);
    }

    /**
     * {@inheritDoc}
     */
    public function cpuFree()
    {
        // @todo implement

        return 0;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuFrequency(bool $format = true)
    {
        // @todo implement

        return 0;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuName(): string
    {
        if (is_file('/proc/cpuinfo')) {
            $cpu = (string) file_get_contents('/proc/cpuinfo');
            if (preg_match('/^model name\s*:\s*(.+)$/mi', $cpu, $matches)) {
                return trim($matches[1]);
            }
        }

        $row   = (string) shell_exec("cat /proc/cpuinfo | grep 'model name' | uniq");
        $array = explode(':', $row);

        return trim($array[1] ?? '');
    }

    /**
     * {@inheritDoc}
     */
    public function cpuProcessors(): int
    {
        // @todo implement

        return 0;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuSpeed(bool $format = true)
    {
        // @todo implement

        return 0;
    }

    /**
     * {@inheritDoc}
     */
    public function cpuVendor(): string
    {
        // @todo implement

        return '';
    }

    /**
     * {@inheritDoc}
     */
    public function diskPartitions(): array
    {
        // @todo implement all mount points

        return ['/'];
    }

    /**
     * {@inheritDoc}
     */
    public function ipsAddress(): array
    {
        $ips = array_merge(
            parent::ipsAddress(),
            $this->findIps('/sbin/ifconfig', 'inet addr:')
        );

        return array_unique(array_filter($ips, static fn ($ip) => ! empty($ip)));
    }

    /**
     * {@inheritDoc}
     */
    public function macAddress(): ?string
    {
        return $this->findMacAddress('/sbin/ifconfig', 'HWaddr');
    }

    /**
     * {@inheritDoc}
     */
    public function osRelease(): string
    {
        return @parse_ini_file('/etc/os-release')['PRETTY_NAME'];
    }

    /**
     * {@inheritDoc}
     */
    public function ramFree(bool $format = true)
    {
        // `free` columns: [0]=Mem:, [1]=total, [2]=used, [3]=free, [4]=shared, [5]=buff/cache, [6]=available
        $kb  = (int) ($this->ram_resources[6] ?? $this->ram_resources[3] ?? 0);
        $ram = 1024 * $kb;

        return $format ? $this->byte2size($ram) : $ram;
    }

    /**
     * {@inheritDoc}
     */
    public function ramList(bool $format = true): array
    {
        // @todo implement

        return [];
    }

    /**
     * {@inheritDoc}
     */
    public function ramTotal(bool $format = true)
    {
        $ram = 1024 * (int) ($this->ram_resources[1] ?? 0);

        return $format ? $this->byte2size($ram) : $ram;
    }
}
