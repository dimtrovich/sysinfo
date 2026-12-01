<?php

use SysinfoSpec\FakeLinux;

describe('Linux adapter', function () {
    it('reads CPU identity, physical cores, processors and frequency', function () {
        $cpuInfo = "processor : 0\nphysical id : 0\ncore id : 0\n"
            . "processor : 1\nphysical id : 0\ncore id : 0\n"
            . "processor : 2\nphysical id : 0\ncore id : 1\n"
            . "processor : 3\nphysical id : 0\ncore id : 1\n"
            . "model name : Example CPU\nvendor_id : Example Vendor\ncpu MHz : 2400.500\n";
        $adapter = new FakeLinux(
            ['free' => "total used free shared buff/cache available\nMem: 1000 500 100 50 0 350 450"],
            ['/proc/cpuinfo' => $cpuInfo]
        );

        expect($adapter->cpuCores())->toBe(2);
        expect($adapter->cpuProcessors())->toBe(4);
        expect($adapter->cpuName())->toBe('Example CPU');
        expect($adapter->cpuVendor())->toBe('Example Vendor');
        expect($adapter->cpuFrequency(false))->toBe(2400500000);
        expect($adapter->cpuFrequency())->toBe('2.4 GHz');
        expect($adapter->cpuSpeed(false))->toBe(2400500000);
        expect($adapter->ramTotal(false))->toBe(1024000);
        expect($adapter->ramFree(false))->toBe(358400);
    });

    it('measures CPU utilization from two counter samples', function () {
        $adapter = new FakeLinux(
            ['free' => ''],
            [
                '/proc/stat' => [
                    "cpu 100 50 20 20 10 0 0 0\n",
                    "cpu 150 80 30 30 10 0 0 0\n",
                ],
            ]
        );

        expect($adapter->cpuFree())->toBe(90.0);

        $unchanged = new FakeLinux(
            ['free' => ''],
            ['/proc/stat' => ["cpu 1 1 1 1\n", "cpu 1 1 1 1\n"]]
        );
        expect($unchanged->cpuFree())->toBe(0);

        $incomplete = new FakeLinux(
            ['free' => ''],
            ['/proc/stat' => ["cpu 1 1 1 1\n", null]]
        );
        expect($incomplete->cpuFree())->toBe(0);
    });

    it('uses platform fallbacks when CPU information is missing', function () {
        $adapter = new FakeLinux(
            [
                'free' => '',
                'getconf _NPROCESSORS_ONLN 2>/dev/null' => '6',
            ],
            [
                '/proc/cpuinfo' => '',
                '/sys/devices/system/cpu/cpu0/cpufreq/cpuinfo_max_freq' => '3200000',
                '/sys/devices/system/cpu/cpu0/cpufreq/scaling_cur_freq' => '1800000',
            ]
        );

        expect($adapter->cpuCores())->toBe(1);
        expect($adapter->cpuProcessors())->toBe(6);
        expect($adapter->cpuFrequency(false))->toBe(3200000000);
        expect($adapter->cpuSpeed(false))->toBe(1800000000);
        expect($adapter->cpuName())->toBe('');
        expect($adapter->cpuVendor())->toBe('');
        expect($adapter->cpuFree())->toBe(0);
        expect($adapter->ramTotal(false))->toBe(0);
        expect($adapter->ramFree(false))->toBe(0);
        expect($adapter->ramList(false))->toBe([]);
    });

    it('lists mounted disks and memory modules with usable fallbacks', function () {
        $adapter = new FakeLinux(
            [
                'free' => "total used free shared buff/cache available\nMem: 1024 500 100 50 0 350 400",
                'dmidecode -t memory 2>/dev/null' => "Size: 8 GB\nSize: No Module Installed\nSize: 4096 MB\n",
            ],
            [
                '/proc/self/mounts' => "/dev/sda1 / ext4 rw 0 0\n"
                    . "tmpfs /run tmpfs rw 0 0\n"
                    . "/dev/sdb1 /media/My\\040Disk ext4 rw 0 0\n"
                    . "proc /proc proc rw 0 0\n",
            ]
        );

        expect($adapter->diskPartitions())->toBe(['/', '/media/My Disk']);
        expect($adapter->ramList(false))->toBe([8589934592, 4294967296]);
        expect($adapter->ramList())->toBe(['8 GB', '4 GB']);

        $fallback = new FakeLinux(['free' => "total used free shared buff/cache available\nMem: 1024 500 100 50 0 350 400"]);
        expect($fallback->ramList(false))->toBe([1048576]);
        expect($fallback->diskPartitions())->toBe([]);

        $fallbackMounts = new FakeLinux(
            ['free' => ''],
            [
                '/proc/self/mounts' => null,
                '/proc/mounts' => "/dev/sda1 / ext4 rw 0 0\n",
            ]
        );
        expect($fallbackMounts->diskPartitions())->toBe(['/']);
    });

    it('finds network addresses and MAC addresses from ifconfig output', function () {
        $_SERVER['SERVER_ADDR'] = '192.0.2.10';
        $_SERVER['SERVER_NAME'] = '';
        $adapter = new FakeLinux(
            [
                'free' => '',
                '/sbin/ifconfig' => "eth0: flags=4163<UP>\n    inet 192.0.2.11 netmask 255.255.255.0\n"
                    . "    ether aa:bb:cc:dd:ee:ff\n",
            ]
        );

        expect($adapter->ipsAddress())->toBe(['192.0.2.10', '192.0.2.11']);
        expect($adapter->macAddress())->toBe('aa:bb:cc:dd:ee:ff');

        unset($_SERVER['SERVER_ADDR']);
        $legacy = new FakeLinux([
            'free' => '',
            '/sbin/ifconfig' => "eth0 Link encap:Ethernet HWaddr AA-BB-CC-DD-EE-FF\n"
                . "inet addr:192.0.2.12 Bcast:192.0.2.255\n",
        ]);
        expect($legacy->macAddress())->toBe('AA-BB-CC-DD-EE-FF');
        expect($legacy->ipsAddress())->toContain('192.0.2.12');
    });

    it('reports the operating system release as a string', function () {
        $adapter = new FakeLinux(
            ['free' => ''],
            ['/etc/os-release' => "NAME=Example\nPRETTY_NAME=\"Example Linux 1.0\"\n"]
        );

        expect($adapter->osRelease())->toBe('Example Linux 1.0');
    });
});
