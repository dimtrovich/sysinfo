<?php

use SysinfoSpec\FakeWindows;

describe('Windows adapter', function () {
    it('reads CPU and memory information from WMIC', function () {
        $adapter = new FakeWindows([
            'where wmic 2>NUL' => 'C:\\Windows\\System32\\wbem\\wmic.exe',
            'wmic cpu get NumberOfCores' => "NumberOfCores\r\n4\r\n",
            'wmic cpu get LoadPercentage' => "LoadPercentage\r\n17\r\n",
            'wmic cpu get Name' => "Name\r\nExample CPU @ 3.20GHz\r\n",
            'wmic cpu get NumberOfLogicalProcessors' => "NumberOfLogicalProcessors\r\n8\r\n",
            'wmic cpu get CurrentClockSpeed' => "CurrentClockSpeed\r\n2800\r\n",
            'wmic cpu get Manufacturer' => "Manufacturer\r\nExample Vendor\r\n",
            'wmic OS get FreePhysicalMemory /Value' => "FreePhysicalMemory=1024\r\n",
            'wmic memorychip get capacity' => "Capacity\r\n8589934592\r\n4294967296\r\n",
            'wmic OS get Caption' => "Caption\r\nWindows Example\r\n",
        ]);

        expect($adapter->cpuCores())->toBe(4);
        expect($adapter->cpuFree())->toBe(17);
        expect($adapter->cpuName())->toBe('Example CPU @ 3.20GHz');
        expect($adapter->cpuProcessors())->toBe(8);
        expect($adapter->cpuFrequency(false))->toBe('3.20GHz');
        expect($adapter->cpuSpeed(false))->toBe(2800000000);
        expect($adapter->cpuVendor())->toBe('Example Vendor');
        expect($adapter->ramFree(false))->toBe(1048576);
        expect($adapter->ramList(false))->toBe([8589934592, 4294967296]);
        expect($adapter->ramList())->toBe(['8 GB', '4 GB']);
        expect($adapter->osRelease())->toBe('Windows Example');
        expect($adapter->ramUsedPercentage(false))->toBeA('float');
    });

    it('falls back to CIM when WMIC is unavailable and caches its result', function () {
        $adapter = new FakeWindows(
            ['where wmic 2>NUL' => ''],
            json_encode([
                'cpu_name' => 'CIM CPU',
                'cpu_cores' => 6,
                'cpu_processors' => 12,
                'cpu_speed_mhz' => 3200,
                'cpu_vendor' => 'CIM Vendor',
                'cpu_load' => 25,
                'ram_free_kb' => 2048,
                'ram_total_kb' => 8192,
                'ram_modules' => [4294967296, 4294967296],
            ])
        );

        expect($adapter->cpuCores())->toBe(6);
        expect($adapter->cpuFree())->toBe(25);
        expect($adapter->cpuName())->toBe('CIM CPU');
        expect($adapter->cpuProcessors())->toBe(12);
        expect($adapter->cpuSpeed(false))->toBe(3200000000);
        expect($adapter->cpuFrequency(false))->toBe(3200000000);
        expect($adapter->cpuVendor())->toBe('CIM Vendor');
        expect($adapter->ramFree(false))->toBe(2097152);
        expect($adapter->ramList(false))->toBe([4294967296, 4294967296]);
        expect($adapter->ramTotal(false))->toBe(8589934592);
    });

    it('uses CIM totals when individual memory modules are absent', function () {
        $adapter = new FakeWindows(
            ['where wmic 2>NUL' => ''],
            '{"ram_total_kb":4096}'
        );

        expect($adapter->ramList(false))->toBe([4194304]);
        expect($adapter->ramList())->toBe(['4 MB']);
    });

    it('handles missing command output and parses Windows network details', function () {
        $adapter = new FakeWindows([
            'where wmic 2>NUL' => '',
            'ipconfig /all' => "Physical Address. . . . . . . . . : AA-BB-CC-DD-EE-FF\r\n",
            'fsutil fsinfo drives' => null,
            'wmic OS get Caption' => null,
            'wmic OS get FreePhysicalMemory /Value' => null,
            'wmic memorychip get capacity' => null,
        ], 'not valid json');

        expect($adapter->macAddress())->toBe('AA-BB-CC-DD-EE-FF');
        expect($adapter->diskPartitions())->toBe([]);
        expect($adapter->osRelease())->toBe('');
        expect($adapter->ramFree(false))->toBe(0);
        expect($adapter->ramList(false))->toBe([]);
        expect($adapter->cpuCores())->toBe(0);

        $noMac = new FakeWindows(['ipconfig /all' => '']);
        expect($noMac->macAddress())->toBe(null);

        $unavailable = new FakeWindows(['where wmic 2>NUL' => ''], null);
        expect($unavailable->cpuName())->toBe('');
    });

    it('returns an empty drive list when the drive command produces no string', function () {
        $adapter = new FakeWindows(['fsutil fsinfo drives' => null]);

        expect($adapter->diskPartitions())->toBe([]);

        $listed = new FakeWindows(['fsutil fsinfo drives' => "Drives: C:\\ Z:\\"]);
        expect($listed->diskPartitions())->toBeA('array');
    });
});
