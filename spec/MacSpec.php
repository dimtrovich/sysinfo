<?php

use SysinfoSpec\FakeMac;

describe('Mac adapter', function () {
    it('reads CPU details and formats measured frequencies', function () {
        $adapter = new FakeMac([
            'sysctl -n hw.physicalcpu 2>/dev/null' => '4',
            'sysctl -n hw.logicalcpu 2>/dev/null' => '8',
            'sysctl -n machdep.cpu.brand_string 2>/dev/null' => 'Intel Example CPU',
            'sysctl -n machdep.cpu.vendor 2>/dev/null' => 'GenuineIntel',
            'sysctl -n hw.cpufrequency 2>/dev/null' => '2400000000',
            "top -l 2 -n 0 | grep 'CPU usage' | tail -1" => 'CPU usage: 12.5% user, 3.25% sys, 84.25% idle',
        ]);

        expect($adapter->cpuCores())->toBe(4);
        expect($adapter->cpuProcessors())->toBe(8);
        expect($adapter->cpuName())->toBe('Intel Example CPU');
        expect($adapter->cpuVendor())->toBe('GenuineIntel');
        expect($adapter->cpuFrequency(false))->toBe(2400000000);
        expect($adapter->cpuFrequency())->toBe('2.4 GHz');
        expect($adapter->cpuSpeed(false))->toBe(2400000000);
        expect($adapter->cpuFree())->toBe(15.75);
    });

    it('falls back to alternative CPU identity and frequency sources', function () {
        $adapter = new FakeMac([
            'sysctl -n hw.cpufrequency 2>/dev/null' => '',
            'sysctl -n hw.cpufrequency_max 2>/dev/null' => '3200000000',
            'sysctl -n machdep.cpu.vendor 2>/dev/null' => '',
            'sysctl -n machdep.cpu.brand_string 2>/dev/null' => 'Apple M3',
            "top -l 2 -n 0 | grep 'CPU usage' | tail -1" => '',
        ]);

        expect($adapter->cpuFrequency(false))->toBe(3200000000);
        expect($adapter->cpuSpeed(false))->toBe(3200000000);
        expect($adapter->cpuVendor())->toBe('Apple');
        expect($adapter->cpuFree())->toBe(0);
    });

    it('reads mounted volumes, network addresses and the MAC address', function () {
        $_SERVER['SERVER_ADDR'] = '192.0.2.20';
        $_SERVER['SERVER_NAME'] = '';
        $adapter = new FakeMac([
            'df -Pk' => "Filesystem 1024-blocks Used Available Capacity Mounted on\n"
                . "broken row\n"
                . "/dev/disk1 1000 500 500 50% /\n"
                . "/dev/disk2 2000 1000 1000 50% /Volumes/Work\n",
            '/sbin/ifconfig' => "en0: flags=8863<UP>\n    inet 192.0.2.21 netmask 0xffffff00\n"
                . "    ether 11:22:33:44:55:66\n",
            'uname -rs' => 'Darwin 24.0.0',
        ]);

        expect($adapter->diskPartitions())->toBe(['/','/Volumes/Work']);
        expect($adapter->ipsAddress())->toBe(['192.0.2.20', '192.0.2.21']);
        expect($adapter->macAddress())->toBe('11:22:33:44:55:66');
        expect($adapter->osRelease())->toBe('Darwin 24.0.0');

        $empty = new FakeMac(['df -Pk' => null, '/sbin/ifconfig' => null]);
        expect($empty->diskPartitions())->toBe([]);
        expect($empty->macAddress())->toBe(null);
    });

    it('calculates available and total memory and supports hostinfo fallback', function () {
        $adapter = new FakeMac([
            'vm_stat' => "Mach Virtual Memory Statistics: (page size of 16384 bytes)\n"
                . "Pages free: 10.\nPages inactive: 20.\nPages speculative: 3.\nPages purgeable: 2.\n",
            'sysctl -n hw.memsize 2>/dev/null' => '17179869184',
        ]);

        expect($adapter->ramFree(false))->toBe(573440);
        expect($adapter->ramTotal(false))->toBe(17179869184);
        expect($adapter->ramList(false))->toBe([17179869184]);
        expect($adapter->ramCount())->toBe(1);

        $fallback = new FakeMac([
            'vm_stat' => '',
            'sysctl -n hw.memsize 2>/dev/null' => '0',
            "hostinfo | grep 'Primary memory available:'" => 'Primary memory available: 8 gigabytes',
        ]);
        expect($fallback->ramFree(false))->toBe(0);
        expect($fallback->ramTotal(false))->toBe(8589934592);
        expect($fallback->ramList(false))->toBe([8589934592]);
    });

    it('handles incomplete memory, CPU and disk command output', function () {
        $adapter = new FakeMac([
            'sysctl -n hw.physicalcpu 2>/dev/null' => '',
            'sysctl -n hw.logicalcpu 2>/dev/null' => '',
            'sysctl -n machdep.cpu.brand_string 2>/dev/null' => '',
            'sysctl -n machdep.cpu.vendor 2>/dev/null' => '',
            'sysctl -n hw.cpufrequency 2>/dev/null' => '',
            'sysctl -n hw.cpufrequency_max 2>/dev/null' => '',
            'sysctl -n hw.memsize 2>/dev/null' => '',
            "hostinfo | grep 'Primary memory available:'" => '',
            'vm_stat' => '',
            'df -Pk' => "Filesystem 1024-blocks Used Available Capacity Mounted on\n",
        ]);

        expect($adapter->cpuCores())->toBe(0);
        expect($adapter->cpuProcessors())->toBe(0);
        expect($adapter->cpuName())->toBe('');
        expect($adapter->cpuVendor())->toBe('');
        expect($adapter->cpuFrequency(false))->toBe(0);
        expect($adapter->cpuSpeed(false))->toBe(0);
        expect($adapter->ramTotal(false))->toBe(0);
        expect($adapter->ramList(false))->toBe([]);
        expect($adapter->diskPartitions())->toBe([]);
    });
});
